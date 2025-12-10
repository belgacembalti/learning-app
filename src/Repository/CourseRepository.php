<?php

namespace App\Repository;

use App\Entity\Course;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CourseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Course::class);
    }

    public function findPublished(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isPublished = true')
            ->andWhere('c.isApproved = true')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findFeatured(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isFeatured = true')
            ->andWhere('c.isPublished = true')
            ->andWhere('c.isApproved = true')
            ->setMaxResults(6)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByTeacher(User $teacher): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.teacher = :teacher')
            ->setParameter('teacher', $teacher)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function searchCourses(?string $query, ?int $categoryId = null, ?int $levelId = null)
    {
        $qb = $this->createQueryBuilder('c')
            ->where('c.isPublished = true')
            ->andWhere('c.isApproved = true');

        if ($query) {
            $qb->andWhere('c.title LIKE :query OR c.description LIKE :query')
                ->setParameter('query', '%' . $query . '%');
        }

        if ($categoryId) {
            $qb->andWhere('c.category = :category')
                ->setParameter('category', $categoryId);
        }

        if ($levelId) {
            $qb->andWhere('c.level = :level')
                ->setParameter('level', $levelId);
        }

        return $qb->orderBy('c.createdAt', 'DESC');
    }

    public function findPendingApproval(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isPublished = true')
            ->andWhere('c.isApproved = false')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countTotal(): int
    {
        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findTopPerforming(int $limit = 5): array
    {
        return $this->createQueryBuilder('c')
            ->select('c as course', 'COUNT(e.id) as enrollmentCount')
            ->leftJoin('c.enrollments', 'e')
            ->groupBy('c.id')
            ->orderBy('enrollmentCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
