<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Entity\Course;
use App\Entity\Notification;
use App\Repository\UserRepository;
use App\Repository\CourseRepository;
use App\Repository\EnrollmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard')]
    public function dashboard(UserRepository $userRepo, CourseRepository $courseRepo, EnrollmentRepository $enrollmentRepo): Response
    {
        $stats = [
            'totalUsers' => $userRepo->countTotal(),
            'totalTeachers' => $userRepo->countTeachers(),
            'totalStudents' => $userRepo->countStudents(),
            'totalCourses' => $courseRepo->countTotal(),
            'totalEnrollments' => $enrollmentRepo->countTotal(),
            'pendingTeachers' => count($userRepo->findPendingTeachers()),
            'pendingCourses' => count($courseRepo->findPendingApproval()),
            'totalRevenue' => $enrollmentRepo->getTotalRevenue(),
            'recentEnrollments' => $enrollmentRepo->findRecent(10),
            'newUsersLast7Days' => $userRepo->countRecentDays(7),
            'topCourses' => $courseRepo->findTopPerforming(5),
            'recentEnrollmentsCount' => $enrollmentRepo->countRecentDays(7),
        ];

        return $this->render('admin/dashboard.html.twig', ['stats' => $stats]);
    }

    #[Route('/users', name: 'admin_users')]
    public function users(UserRepository $userRepo): Response
    {
        $users = $userRepo->findAll();
        return $this->render('admin/users.html.twig', ['users' => $users]);
    }

    #[Route('/users/{id}/activate', name: 'admin_user_activate')]
    public function activateUser(User $user, EntityManagerInterface $em): Response
    {
        $user->setIsActive(!$user->isActive());
        $em->flush();

        $this->addFlash('success', 'User status updated successfully.');
        return $this->redirectToRoute('admin_users');
    }

    #[Route('/users/{id}/approve', name: 'admin_user_approve')]
    public function approveUser(User $user, EntityManagerInterface $em): Response
    {
        $user->setIsApproved(true);
        $em->flush();

        // Create notification
        $notification = new Notification();
        $notification->setUser($user);
        $notification->setTitle('Account Approved');
        $notification->setMessage('Your teacher account has been approved! You can now start creating courses.');
        $notification->setType(Notification::TYPE_TEACHER_APPROVED);
        $em->persist($notification);
        $em->flush();

        $this->addFlash('success', 'Teacher approved successfully.');
        return $this->redirectToRoute('admin_users');
    }

    #[Route('/courses', name: 'admin_courses')]
    public function courses(CourseRepository $courseRepo): Response
    {
        $courses = $courseRepo->findAll();
        return $this->render('admin/courses.html.twig', ['courses' => $courses]);
    }

    #[Route('/courses/{id}/approve', name: 'admin_course_approve')]
    public function approveCourse(Course $course, EntityManagerInterface $em): Response
    {
        $course->setIsApproved(true);
        $em->flush();

        // Notify teacher
        $notification = new Notification();
        $notification->setUser($course->getTeacher());
        $notification->setTitle('Course Approved');
        $notification->setMessage('Your course "' . $course->getTitle() . '" has been approved and is now visible to students.');
        $notification->setType(Notification::TYPE_COURSE_APPROVED);
        $em->persist($notification);
        $em->flush();

        $this->addFlash('success', 'Course approved successfully.');
        return $this->redirectToRoute('admin_courses');
    }

    #[Route('/courses/{id}/feature', name: 'admin_course_feature')]
    public function featureCourse(Course $course, EntityManagerInterface $em): Response
    {
        $course->setIsFeatured(!$course->isFeatured());
        $em->flush();

        $this->addFlash('success', 'Course featured status updated.');
        return $this->redirectToRoute('admin_courses');
    }

    #[Route('/courses/{id}/delete', name: 'admin_course_delete', methods: ['POST'])]
    public function deleteCourse(Course $course, EntityManagerInterface $em): Response
    {
        $em->remove($course);
        $em->flush();

        $this->addFlash('success', 'Course deleted successfully.');
        return $this->redirectToRoute('admin_courses');
    }

    #[Route('/broadcast', name: 'admin_broadcast')]
    public function broadcast(Request $request, UserRepository $userRepo, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $title = $request->request->get('title');
            $message = $request->request->get('message');
            $target = $request->request->get('target'); // all, teachers, students

            $users = match ($target) {
                'teachers' => $userRepo->findTeachers(),
                'students' => $userRepo->findStudents(),
                default => $userRepo->findAll(),
            };

            foreach ($users as $user) {
                $notification = new Notification();
                $notification->setUser($user);
                $notification->setTitle($title);
                $notification->setMessage($message);
                $notification->setType(Notification::TYPE_ANNOUNCEMENT);
                $em->persist($notification);
            }

            $em->flush();

            $this->addFlash('success', 'Broadcast sent to ' . count($users) . ' users.');
            return $this->redirectToRoute('admin_dashboard');
        }

        return $this->render('admin/broadcast.html.twig');
    }
}
