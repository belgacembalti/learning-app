<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Category;
use App\Entity\Level;
use App\Entity\Course;
use App\Entity\Section;
use App\Entity\Lesson;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Create Levels (required for platform to work)
        $levels = [];
        foreach (['Beginner', 'Intermediate', 'Advanced', 'Expert'] as $levelName) {
            $level = new Level();
            $level->setName($levelName);
            $manager->persist($level);
            $levels[] = $level;
        }

        // Create Categories (required for platform to work)
        $categories = [];
        $categoryNames = ['Programming', 'Design', 'Business', 'Marketing', 'Data Science', 'Photography'];
        foreach ($categoryNames as $catName) {
            $category = new Category();
            $category->setName($catName);
            $category->setSlug(strtolower(str_replace(' ', '-', $catName)));
            $category->setDescription('Learn ' . $catName);
            $manager->persist($category);
            $categories[] = $category;
        }

        $manager->flush();

        // No sample users or courses - clean database ready for your data
    }
}
