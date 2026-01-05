<?php

namespace App\Controller;

use App\Repository\CourseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(CourseRepository $courseRepo, \App\Repository\CategoryRepository $categoryRepo): Response
    {
        $courses = $courseRepo->findPublished();
        $courses = array_slice($courses, 0, 6);
        $categories = $categoryRepo->findAll();

        return $this->render('home/index.html.twig', [
            'courses' => $courses,
            'categories' => $categories,
        ]);
    }

    #[Route('/about', name: 'about')]
    public function about(): Response
    {
        return $this->render('home/about.html.twig');
    }
}
