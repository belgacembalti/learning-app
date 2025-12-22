<?php

namespace App\Controller\Student;

use App\Entity\Course;
use App\Entity\Enrollment;
use App\Entity\Lesson;
use App\Entity\Progress;
use App\Entity\Quiz;
use App\Entity\QuizAttempt;
use App\Entity\Comment;
use App\Entity\Rating;
use App\Entity\Certificate;
use App\Repository\CourseRepository;
use App\Repository\CategoryRepository;
use App\Repository\LevelRepository;
use App\Repository\EnrollmentRepository;
use App\Repository\ProgressRepository;
use App\Repository\QuizRepository;
use App\Repository\QuizAttemptRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/student')]
class StudentController extends AbstractController
{
    #[Route('/dashboard', name: 'student_dashboard')]
    public function dashboard(EnrollmentRepository $enrollmentRepo): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $enrollments = $enrollmentRepo->findByStudent($user);

        $completed = array_filter($enrollments, fn($e) => $e->isCompleted());
        $inProgress = array_filter($enrollments, fn($e) => !$e->isCompleted() && $e->getProgress() > 0);

        return $this->render('student/dashboard.html.twig', [
            'enrollments' => $enrollments,
            'totalCourses' => count($enrollments),
            'completedCourses' => count($completed),
            'inProgressCourses' => count($inProgress),
        ]);
    }

    #[Route('/courses/browse', name: 'student_courses_browse')]
    public function browseCourses(CourseRepository $courseRepo, CategoryRepository $categoryRepo, LevelRepository $levelRepo, Request $request): Response
    {
        $query = $request->query->get('q');
        $categoryId = $request->query->get('category') ? (int) $request->query->get('category') : null;
        $levelId = $request->query->get('level') ? (int) $request->query->get('level') : null;

        $queryBuilder = $courseRepo->searchCourses($query, $categoryId, $levelId);
        $courses = $queryBuilder->getQuery()->getResult();

        return $this->render('student/courses_browse.html.twig', [
            'courses' => $courses,
            'categories' => $categoryRepo->findAll(),
            'levels' => $levelRepo->findAll(),
            'currentQuery' => $query,
            'currentCategory' => $categoryId,
            'currentLevel' => $levelId,
        ]);
    }

    #[Route('/courses/{id}', name: 'student_course_show')]
    public function showCourse(Course $course, EnrollmentRepository $enrollmentRepo): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $enrollment = $enrollmentRepo->findEnrollment($user, $course);

        return $this->render('student/course_show.html.twig', [
            'course' => $course,
            'enrollment' => $enrollment,
            'isEnrolled' => $enrollment !== null,
        ]);
    }

    #[Route('/courses/{id}/enroll', name: 'student_course_enroll', methods: ['POST'])]
    public function enrollCourse(Course $course, EnrollmentRepository $enrollmentRepo, EntityManagerInterface $em): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if ($enrollmentRepo->findEnrollment($user, $course)) {
            $this->addFlash('warning', 'You are already enrolled in this course.');
            return $this->redirectToRoute('student_course_show', ['id' => $course->getId()]);
        }

        $enrollment = new Enrollment();
        $enrollment->setStudent($user);
        $enrollment->setCourse($course);

        // Create progress records for all lessons
        foreach ($course->getSections() as $section) {
            foreach ($section->getLessons() as $lesson) {
                $progress = new Progress();
                $progress->setEnrollment($enrollment);
                $progress->setLesson($lesson);
                $enrollment->addProgressRecord($progress);
            }
        }

        $em->persist($enrollment);
        $em->flush();

        $this->addFlash('success', 'Successfully enrolled in course!');
        return $this->redirectToRoute('student_course_learn', ['id' => $course->getId()]);
    }

    #[Route('/courses/{id}/learn', name: 'student_course_learn')]
    public function learnCourse(Course $course, EnrollmentRepository $enrollmentRepo): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $enrollment = $enrollmentRepo->findEnrollment($user, $course);

        if (!$enrollment) {
            return $this->redirectToRoute('student_course_show', ['id' => $course->getId()]);
        }

        // Get first lesson
        $firstLesson = null;
        foreach ($course->getSections() as $section) {
            if ($section->getLessons()->count() > 0) {
                $firstLesson = $section->getLessons()->first();
                break;
            }
        }

        if ($firstLesson) {
            return $this->redirectToRoute('student_lesson_view', ['id' => $firstLesson->getId()]);
        }

        return $this->render('student/course_learn.html.twig', [
            'course' => $course,
            'enrollment' => $enrollment,
        ]);
    }

    #[Route('/lessons/{id}', name: 'student_lesson_view')]
    public function viewLesson(Lesson $lesson, EnrollmentRepository $enrollmentRepo, ProgressRepository $progressRepo): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $course = $lesson->getSection()->getCourse();
        $enrollment = $enrollmentRepo->findEnrollment($user, $course);

        if (!$enrollment) {
            throw $this->createAccessDeniedException();
        }

        $progressRecord = $progressRepo->findOneBy([
            'enrollment' => $enrollment,
            'lesson' => $lesson
        ]);

        return $this->render('student/lesson_view.html.twig', [
            'lesson' => $lesson,
            'course' => $course,
            'enrollment' => $enrollment,
            'progressRecord' => $progressRecord,
        ]);
    }

    #[Route('/lessons/{id}/complete', name: 'student_lesson_complete', methods: ['POST'])]
    public function completeLesson(Lesson $lesson, EnrollmentRepository $enrollmentRepo, ProgressRepository $progressRepo, EntityManagerInterface $em): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $course = $lesson->getSection()->getCourse();
        $enrollment = $enrollmentRepo->findEnrollment($user, $course);

        if (!$enrollment) {
            throw $this->createAccessDeniedException();
        }

        $progressRecord = $progressRepo->findOneBy([
            'enrollment' => $enrollment,
            'lesson' => $lesson
        ]);

        if ($progressRecord && !$progressRecord->isCompleted()) {
            $progressRecord->setIsCompleted(true);

            // Update enrollment progress
            $totalLessons = $course->getTotalLessons();
            $completedLessons = count(array_filter(
                $enrollment->getProgressRecords()->toArray(),
                fn($p) => $p->isCompleted()
            ));

            $enrollment->setProgress(($completedLessons / $totalLessons) * 100);

            // Check if course is completed
            if ($completedLessons === $totalLessons && !$enrollment->getCompletedAt()) {
                $enrollment->setCompletedAt(new \DateTimeImmutable());

                // Generate certificate
                $certificate = new Certificate();
                $certificate->setEnrollment($enrollment);
                $certificate->setStudent($user);
                $certificate->setCourse($course);
                $em->persist($certificate);
            }

            $em->flush();
        }

        return $this->json(['success' => true, 'progress' => $enrollment->getProgress()]);
    }

    #[Route('/quizzes/{id}/take', name: 'student_quiz_take')]
    public function takeQuiz(Quiz $quiz, EnrollmentRepository $enrollmentRepo, QuizAttemptRepository $attemptRepo): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $enrollment = $enrollmentRepo->findEnrollment($user, $quiz->getCourse());

        if (!$enrollment) {
            throw $this->createAccessDeniedException();
        }

        $previousAttempts = $attemptRepo->findBy([
            'quiz' => $quiz,
            'student' => $user
        ]);

        return $this->render('student/quiz_take.html.twig', [
            'quiz' => $quiz,
            'previousAttempts' => $previousAttempts,
        ]);
    }

    #[Route('/quizzes/{id}/submit', name: 'student_quiz_submit', methods: ['POST'])]
    public function submitQuiz(Quiz $quiz, Request $request, EntityManagerInterface $em): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $answers = $request->request->all('answers');
        $score = 0;
        $totalQuestions = count($quiz->getQuestions());

        foreach ($quiz->getQuestions() as $question) {
            $selectedAnswerId = $answers[$question->getId()] ?? null;
            if ($selectedAnswerId) {
                foreach ($question->getAnswers() as $answer) {
                    if ($answer->getId() == $selectedAnswerId && $answer->isCorrect()) {
                        $score++;
                        break;
                    }
                }
            }
        }

        $scorePercentage = ($score / $totalQuestions) * 100;
        $isPassed = $scorePercentage >= $quiz->getPassingScore();

        $attempt = new QuizAttempt();
        $attempt->setQuiz($quiz);
        $attempt->setStudent($user);
        $attempt->setScore((int) $scorePercentage);
        $attempt->setIsPassed($isPassed);
        $attempt->setAnswers($answers);

        $em->persist($attempt);
        $em->flush();

        return $this->redirectToRoute('student_quiz_results', ['id' => $attempt->getId()]);
    }

    #[Route('/quiz-attempts/{id}/results', name: 'student_quiz_results')]
    public function quizResults(QuizAttempt $attempt): Response
    {
        if ($attempt->getStudent() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('student/quiz_results.html.twig', ['attempt' => $attempt]);
    }

    #[Route('/courses/{id}/certificate', name: 'student_course_certificate')]
    public function downloadCertificate(Course $course, EnrollmentRepository $enrollmentRepo): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $enrollment = $enrollmentRepo->findEnrollment($user, $course);

        if (!$enrollment || !$enrollment->isCompleted()) {
            throw $this->createAccessDeniedException();
        }

        $certificate = $enrollment->getCertificates()->first();
        if (!$certificate) {
            throw $this->createNotFoundException();
        }

        $html = $this->renderView('student/certificate_pdf.html.twig', [
            'certificate' => $certificate,
            'student' => $user,
            'course' => $course,
        ]);

        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="certificate-' . $certificate->getCertificateCode() . '.pdf"'
        ]);
    }

    #[Route('/courses/{id}/comment', name: 'student_course_comment', methods: ['POST'])]
    public function addComment(Course $course, Request $request, EntityManagerInterface $em): Response
    {
        $comment = new Comment();
        $comment->setCourse($course);
        $comment->setUser($this->getUser());
        $comment->setContent($request->request->get('content'));

        $em->persist($comment);
        $em->flush();

        $this->addFlash('success', 'Comment added successfully!');
        return $this->redirectToRoute('student_course_show', ['id' => $course->getId()]);
    }

    #[Route('/courses/{id}/rate', name: 'student_course_rate', methods: ['POST'])]
    public function rateCourse(Course $course, Request $request, EntityManagerInterface $em): Response
    {
        $rating = new Rating();
        $rating->setCourse($course);
        $rating->setUser($this->getUser());
        $rating->setRating((int) $request->request->get('rating'));
        $rating->setReview($request->request->get('review'));

        $em->persist($rating);
        $em->flush();

        $this->addFlash('success', 'Rating submitted successfully!');
        return $this->redirectToRoute('student_course_show', ['id' => $course->getId()]);
    }

    #[Route('/profile', name: 'student_profile')]
    public function profile(): Response
    {
        return $this->render('student/profile.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/profile/edit', name: 'student_profile_edit')]
    public function editProfile(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher, SluggerInterface $slugger): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $user->setFirstName($request->request->get('firstName'));
            $user->setLastName($request->request->get('lastName'));
            $user->setEmail($request->request->get('email'));

            // Handle avatar upload
            $avatarFile = $request->files->get('avatar');
            if ($avatarFile) {
                $originalFilename = pathinfo($avatarFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $avatarFile->guessExtension();

                try {
                    $avatarFile->move($this->getParameter('kernel.project_dir') . '/public/uploads/avatars', $newFilename);
                    $user->setAvatar($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('warning', 'Avatar upload failed.');
                }
            }

            // Handle password change
            $newPassword = $request->request->get('newPassword');
            if (!empty($newPassword)) {
                $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
                $user->setPassword($hashedPassword);
            }

            $em->flush();

            $this->addFlash('success', 'Profile updated successfully!');
            return $this->redirectToRoute('student_profile');
        }

        return $this->render('student/profile_edit.html.twig', [
            'user' => $user,
        ]);
    }
}
