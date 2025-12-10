<?php

namespace App\Repository;

use App\Entity\Enrollment;
use App\Entity\User;
use App\Entity\Course;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class EnrollmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Enrollment::class);
    }

    public function findByStudent(User $student): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.student = :student')
            ->setParameter('student', $student)
            ->orderBy('e.enrolledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByCourse(Course $course): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.course = :course')
            ->setParameter('course', $course)
            ->orderBy('e.enrolledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findEnrollment(User $student, Course $course): ?Enrollment
    {
        return $this->createQueryBuilder('e')
            ->where('e.student = :student')
            ->andWhere('e.course = :course')
            ->setParameter('student', $student)
            ->setParameter('course', $course)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countTotal(): int
    {
        return $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countByCourse(Course $course): int
    {
        return $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.course = :course')
            ->setParameter('course', $course)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findRecent(int $limit = 5): array
    {
        return $this->createQueryBuilder('e')
            ->orderBy('e.enrolledAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countRecentDays(int $days = 7): int
    {
        return $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.enrolledAt >= :date')
            ->setParameter('date', new \DateTime("- $days days"))
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getTotalRevenue(): float
    {
        return (float) $this->createQueryBuilder('e')
            ->join('e.course', 'c')
            ->select('SUM(c.price)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
