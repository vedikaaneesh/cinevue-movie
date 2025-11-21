<?php

namespace App\Entity;

use App\Repository\ScreeningRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// --- REQUIRED IMPORTS FOR COLLECTION RELATIONSHIP ---
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
// Make sure to import the new Ticket entity
use App\Entity\Ticket; 

#[ORM\Entity(repositoryClass: ScreeningRepository::class)]
class Screening
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(length: 255)]
    private ?string $time = null;

    // Capacity field: Total tickets available for this showtime
    #[ORM\Column]
    private ?int $ticketLimit = null;

    // Sold field: Tracks how many tickets have been sold
    #[ORM\Column]
    private ?int $ticketsSold = 0;

    #[ORM\Column]
    private ?float $price = null;

    // ManyToOne relationship with Movie
    #[ORM\ManyToOne(inversedBy: 'screenings')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Movie $movie = null;

    // --- NEW ONE-TO-MANY RELATIONSHIP TO TICKET ---
    #[ORM\OneToMany(mappedBy: 'screening', targetEntity: Ticket::class, orphanRemoval: true)]
    private Collection $tickets;


    // --- CONSTRUCTOR: Initialize the tickets collection ---
    public function __construct()
    {
        $this->tickets = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        $this->date = $date;
        return $this;
    }

    public function getTime(): ?string
    {
        return $this->time;
    }

    public function setTime(string $time): static
    {
        $this->time = $time;
        return $this;
    }

    public function getTicketLimit(): ?int
    {
        return $this->ticketLimit;
    }

    public function setTicketLimit(int $ticketLimit): static
    {
        $this->ticketLimit = $ticketLimit;
        return $this;
    }

    public function getTicketsSold(): ?int
    {
        return $this->ticketsSold;
    }

    public function setTicketsSold(int $ticketsSold): static
    {
        $this->ticketsSold = $ticketsSold;
        return $this;
    }

    // Helper method to get available tickets
    public function getTicketsAvailable(): int
    {
        return $this->ticketLimit - $this->ticketsSold;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): static
    {
        $this->price = $price;
        return $this;
    }

    public function getMovie(): ?Movie
    {
        return $this->movie;
    }

    public function setMovie(?Movie $movie): static
    {
        $this->movie = $movie;
        return $this;
    }

    // --- GETTERS/SETTERS FOR THE NEW 'tickets' COLLECTION ---

    /**
     * @return Collection<int, Ticket>
     */
    public function getTickets(): Collection
    {
        return $this->tickets;
    }

    public function addTicket(Ticket $ticket): static
    {
        if (!$this->tickets->contains($ticket)) {
            $this->tickets->add($ticket);
            $ticket->setScreening($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): static
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getScreening() === $this) {
                $ticket->setScreening(null);
            }
        }

        return $this;
    }
}