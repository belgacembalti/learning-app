<?php

namespace App\Entity;

use App\Repository\EnrollmentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EnrollmentRepository::class)]
class Enrollment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'enrollments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $student = null;

    #[ORM\ManyToOne(inversedBy: 'enrollments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Course $course = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $enrolledAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    #[ORM\Column]
    private float $progress = 0.0;

    #[ORM\OneToMany(mappedBy: 'enrollment', targetEntity: Progress::class, orphanRemoval: true, cascade: ['persist', 'remove'])]
    private Collection $progressRecords;

    #[ORM\OneToMany(mappedBy: 'enrollment', targetEntity: Certificate::class, orphanRemoval: true)]
    private Collection $certificates;

    public function __construct()
    {
        $this->progressRecords = new ArrayCollection();
        $this->certificates = new ArrayCollection();
        $this->enrolledAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStudent(): ?User
    {
        return $this->student;
    }

    public function setStudent(?User $student): static
    {
        $this->student = $student;
        return $this;
    }

    public function getCourse(): ?Course
    {
        return $this->course;
    }

    public function setCourse(?Course $course): static
    {
        $this->course = $course;
        return $this;
    }

    public function getEnrolledAt(): ?\DateTimeImmutable
    {
        return $this->enrolledAt;
    }

    public function setEnrolledAt(\DateTimeImmutable $enrolledAt): static
    {
        $this->enrolledAt = $enrolledAt;
        return $this;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?\DateTimeImmutable $completedAt): static
    {
        $this->completedAt = $completedAt;
        return $this;
    }

    public function getProgress(): float
    {
        return $this->progress;
    }

    public function setProgress(float $progress): static
    {
        $this->progress = $progress;
        return $this;
    }

    /**
     * @return Collection<int, Progress>
     */
    public function getProgressRecords(): Collection
    {
        return $this->progressRecords;
    }

    public function addProgressRecord(Progress $progressRecord): static
    {
        if (!$this->progressRecords->contains($progressRecord)) {
            $this->progressRecords->add($progressRecord);
            $progressRecord->setEnrollment($this);
        }
        return $this;
    }

    public function removeProgressRecord(Progress $progressRecord): static
    {
        if ($this->progressRecords->removeElement($progressRecord)) {
            if ($progressRecord->getEnrollment() === $this) {
                $progressRecord->setEnrollment(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, Certificate>
     */
    public function getCertificates(): Collection
    {
        return $this->certificates;
    }

    public function addCertificate(Certificate $certificate): static
    {
        if (!$this->certificates->contains($certificate)) {
            $this->certificates->add($certificate);
            $certificate->setEnrollment($this);
        }
        return $this;
    }

    public function removeCertificate(Certificate $certificate): static
    {
        if ($this->certificates->removeElement($certificate)) {
            if ($certificate->getEnrollment() === $this) {
                $certificate->setEnrollment(null);
            }
        }
        return $this;
    }

    public function isCompleted(): bool
    {
        return $this->completedAt !== null;
    }
}
