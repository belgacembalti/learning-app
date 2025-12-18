<?php

namespace App\Controller\Teacher;

use App\Entity\Course;
use App\Entity\Section;
use App\Entity\Lesson;
use App\Entity\Quiz;
use App\Entity\Question;
use App\Entity\Answer;
use App\Repository\CourseRepository;
use App\Repository\CategoryRepository;
use App\Repository\LevelRepository;
use App\Repository\EnrollmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/teacher')]
class TeacherController extends AbstractController
{
    #[Route('/dashboard', name: 'teacher_dashboard')]
    public function dashboard(CourseRepository $courseRepo, EnrollmentRepository $enrollmentRepo): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user->isApproved()) {
            return $this->render('teacher/pending_approval.html.twig');
        }

        $courses = $courseRepo->findByTeacher($user);
        $totalEnrollments = 0;
        foreach ($courses as $course) {
            $totalEnrollments += $enrollmentRepo->countByCourse($course);
        }

        return $this->render('teacher/dashboard.html.twig', [
            'courses' => $courses,
            'totalCourses' => count($courses),
            'totalEnrollments' => $totalEnrollments,
        ]);
    }

    #[Route('/courses', name: 'teacher_courses')]
    public function courses(CourseRepository $courseRepo): Response
    {
        $user = $this->getUser();
        if (!$user->isApproved()) {
            return $this->redirectToRoute('teacher_dashboard');
        }
        $courses = $courseRepo->findByTeacher($user);
        return $this->render('teacher/courses.html.twig', ['courses' => $courses]);
    }

    #[Route('/courses/new', name: 'teacher_course_new')]
    public function newCourse(Request $request, EntityManagerInterface $em, CategoryRepository $categoryRepo, LevelRepository $levelRepo, SluggerInterface $slugger): Response
    {
        if ($request->isMethod('POST')) {
            $course = new Course();
            $course->setTitle($request->request->get('title'));
            $course->setDescription($request->request->get('description'));
            $course->setCategory($categoryRepo->find($request->request->get('category')));
            $course->setLevel($levelRepo->find($request->request->get('level')));
            $course->setTeacher($this->getUser());
            $course->setPrice($request->request->get('price') ?: null);

            // Handle file upload
            $thumbnailFile = $request->files->get('thumbnail');
            if ($thumbnailFile) {
                $originalFilename = pathinfo($thumbnailFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $thumbnailFile->guessExtension();

                try {
                    $thumbnailFile->move($this->getParameter('kernel.project_dir') . '/public/uploads/courses', $newFilename);
                    $course->setThumbnail($newFilename);
                } catch (FileException $e) {
                    // Handle exception
                }
            }

            $em->persist($course);
            $em->flush();

            $this->addFlash('success', 'Course created successfully!');
            return $this->redirectToRoute('teacher_course_edit', ['id' => $course->getId()]);
        }

        return $this->render('teacher/course_new.html.twig', [
            'categories' => $categoryRepo->findAll(),
            'levels' => $levelRepo->findAll(),
        ]);
    }

    #[Route('/courses/{id}/edit', name: 'teacher_course_edit')]
    public function editCourse(Course $course, Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        if ($course->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $course->setTitle($request->request->get('title'));
            $course->setDescription($request->request->get('description'));

            $thumbnailFile = $request->files->get('thumbnail');
            if ($thumbnailFile) {
                $originalFilename = pathinfo($thumbnailFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $thumbnailFile->guessExtension();

                try {
                    $thumbnailFile->move($this->getParameter('kernel.project_dir') . '/public/uploads/courses', $newFilename);
                    $course->setThumbnail($newFilename);
                } catch (FileException $e) {
                }
            }

            $em->flush();
            $this->addFlash('success', 'Course updated successfully!');
        }

        return $this->render('teacher/course_edit.html.twig', ['course' => $course]);
    }

    #[Route('/courses/{id}/publish', name: 'teacher_course_publish')]
    public function publishCourse(Course $course, EntityManagerInterface $em): Response
    {
        if ($course->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $course->setIsPublished(!$course->isPublished());
        $em->flush();

        $this->addFlash('success', 'Course ' . ($course->isPublished() ? 'published' : 'unpublished') . ' successfully!');
        return $this->redirectToRoute('teacher_dashboard');
    }

    #[Route('/courses/{id}/sections/new', name: 'teacher_section_new')]
    public function newSection(Course $course, Request $request, EntityManagerInterface $em): Response
    {
        if ($course->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $section = new Section();
            $section->setTitle($request->request->get('title'));
            $section->setPosition(count($course->getSections()));
            $section->setCourse($course);

            $em->persist($section);
            $em->flush();

            $this->addFlash('success', 'Section added successfully!');
            return $this->redirectToRoute('teacher_course_edit', ['id' => $course->getId()]);
        }

        return $this->render('teacher/section_new.html.twig', ['course' => $course]);
    }

    #[Route('/sections/{id}/lessons/new', name: 'teacher_lesson_new')]
    public function newLesson(Section $section, Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        if ($section->getCourse()->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $lesson = new Lesson();
            $lesson->setTitle($request->request->get('title'));
            $lesson->setType($request->request->get('type'));
            $lesson->setContent($request->request->get('content'));
            $lesson->setVideoUrl($request->request->get('videoUrl'));
            $lesson->setPosition(count($section->getLessons()));
            $lesson->setSection($section);

            // Handle file upload for PDF
            $file = $request->files->get('file');
            if ($file) {
                $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

                try {
                    $file->move($this->getParameter('kernel.project_dir') . '/public/uploads/lessons', $newFilename);
                    $lesson->setFilePath($newFilename);
                } catch (FileException $e) {
                }
            }

            $em->persist($lesson);
            $em->flush();

            $this->addFlash('success', 'Lesson added successfully!');
            return $this->redirectToRoute('teacher_course_edit', ['id' => $section->getCourse()->getId()]);
        }

        return $this->render('teacher/lesson_new.html.twig', ['section' => $section]);
    }

    #[Route('/courses/{id}/quizzes/new', name: 'teacher_quiz_new')]
    public function newQuiz(Course $course, Request $request, EntityManagerInterface $em): Response
    {
        if ($course->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $quiz = new Quiz();
            $quiz->setTitle($request->request->get('title'));
            $quiz->setDescription($request->request->get('description'));
            $quiz->setPassingScore((int) $request->request->get('passingScore'));
            $quiz->setAllowRetry((bool) $request->request->get('allowRetry'));
            $quiz->setCourse($course);

            $em->persist($quiz);
            $em->flush();

            $this->addFlash('success', 'Quiz created successfully!');
            return $this->redirectToRoute('teacher_quiz_edit', ['id' => $quiz->getId()]);
        }

        return $this->render('teacher/quiz_new.html.twig', ['course' => $course]);
    }

    #[Route('/quizzes/{id}/edit', name: 'teacher_quiz_edit')]
    public function editQuiz(Quiz $quiz): Response
    {
        if ($quiz->getCourse()->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('teacher/quiz_edit.html.twig', ['quiz' => $quiz]);
    }

    #[Route('/quizzes/{id}/questions/new', name: 'teacher_question_new')]
    public function newQuestion(Quiz $quiz, Request $request, EntityManagerInterface $em): Response
    {
        if ($quiz->getCourse()->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $question = new Question();
            $question->setQuestionText($request->request->get('questionText'));
            $question->setPosition(count($quiz->getQuestions()));
            $question->setQuiz($quiz);

            // Add answers
            $answers = $request->request->all('answers');
            $correctAnswers = $request->request->all('correct');

            foreach ($answers as $index => $answerText) {
                if (!empty($answerText)) {
                    $answer = new Answer();
                    $answer->setAnswerText($answerText);
                    $answer->setIsCorrect(in_array($index, $correctAnswers));
                    $answer->setQuestion($question);
                    $question->addAnswer($answer);
                }
            }

            $em->persist($question);
            $em->flush();

            $this->addFlash('success', 'Question added successfully!');
            return $this->redirectToRoute('teacher_quiz_edit', ['id' => $quiz->getId()]);
        }

        return $this->render('teacher/question_new.html.twig', ['quiz' => $quiz]);
    }

    #[Route('/courses/{id}/students', name: 'teacher_course_students')]
    public function courseStudents(Course $course, EnrollmentRepository $enrollmentRepo): Response
    {
        if ($course->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $enrollments = $enrollmentRepo->findByCourse($course);

        return $this->render('teacher/course_students.html.twig', [
            'course' => $course,
            'enrollments' => $enrollments,
        ]);
    }

    #[Route('/profile', name: 'teacher_profile')]
    public function profile(): Response
    {
        return $this->render('teacher/profile.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/profile/edit', name: 'teacher_profile_edit')]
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
            return $this->redirectToRoute('teacher_profile');
        }

        return $this->render('teacher/profile_edit.html.twig', [
            'user' => $user,
        ]);
    }
}
