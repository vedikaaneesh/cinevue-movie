<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Entity\Screening;
use App\Entity\Ticket;
use App\Repository\MovieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class UserDashboardController extends AbstractController
{
    #[Route('/user/dashboard', name: 'app_user_dashboard')]
    public function index(MovieRepository $movieRepository): Response
    {
        // 1. Fetch movies where status is 'Active'
        $nowPlayingMovies = $movieRepository->findBy(['status' => 'Active'], ['releaseDate' => 'DESC']);

        // 2. Fetch movies where status is 'Upcoming'
        $comingSoonMovies = $movieRepository->findBy(['status' => 'Upcoming'], ['releaseDate' => 'ASC']);

        // 3. Pass both collections to the Twig template
        return $this->render('user_dashboard/index.html.twig', [
            'now_playing_movies' => $nowPlayingMovies,
            'coming_soon_movies' => $comingSoonMovies,
        ]);
    }

    #[Route('/movie/{id}', name: 'app_movie_details', methods: ['GET'])]
    public function details(Movie $movie): Response
    {
        // The Movie object is already fetched and ready to be passed to the template
        return $this->render('user_dashboard/details.html.twig', [
            'movie' => $movie,
        ]);
    }

    /**
     * Handles both displaying the seat map (GET) and processing the booking (POST).
     * Uses {screeningId} to fetch the specific showtime entity.
     */
    #[Route('/booking/{screeningId}', name: 'app_movie_booking', methods: ['GET', 'POST'])]
    public function booking(
        int $screeningId, 
        Request $request, 
        EntityManagerInterface $entityManager
    ): Response
    {
        /** @var Screening $screening */
        $screening = $entityManager->getRepository(Screening::class)->find($screeningId);

        if (!$screening) {
            throw $this->createNotFoundException('Screening not found.');
        }

        // --- 1. GET BOOKED SEATS DATA ---
        // Fetch all Ticket entities related to this screening
        $bookedTickets = $entityManager->getRepository(Ticket::class)->findBy(['screening' => $screening]);
        
        // Map them to an array of seat number strings (e.g., ['A5', 'J10'])
        $bookedSeats = array_map(fn (Ticket $ticket) => $ticket->getSeatNumber(), $bookedTickets);
        
        // Define seat map structure (Rows A-J, Seats 1-10 for 100 total)
        // **If your ticket limit is 100, this 10x10 layout is appropriate.**
        $seatRows = range('A', 'J');
        $seatsPerRow = range(1, 10); 
        
        // --- 2. HANDLE BOOKING SUBMISSION (POST) ---
        if ($request->isMethod('POST')) {
            // Check authentication
            if (!$this->getUser()) {
                $this->addFlash('error', 'You must be logged in to book tickets.');
                return $this->redirectToRoute('app_login'); // Replace with your actual login route
            }
            
            $selectedSeatsJson = $request->request->get('selected_seats');
            $selectedSeats = json_decode($selectedSeatsJson, true);

            if (empty($selectedSeats)) {
                $this->addFlash('error', 'Please select at least one seat.');
                return $this->redirectToRoute('app_movie_booking', ['screeningId' => $screeningId]);
            }

            $user = $this->getUser();
            $newTicketCount = count($selectedSeats);
            $currentTicketsSold = count($bookedSeats); // Use the Ticket entity count as the source of truth

            // Capacity Check
            if ($currentTicketsSold + $newTicketCount > $screening->getTicketLimit()) {
                 $this->addFlash('error', 'Cannot book, exceeds ticket limit of ' . $screening->getTicketLimit() . '.');
                 return $this->redirectToRoute('app_movie_booking', ['screeningId' => $screeningId]);
            }

            // Double Booking Check (in case someone booked a selected seat milliseconds before)
            $alreadyBooked = array_intersect($selectedSeats, $bookedSeats);

            if (!empty($alreadyBooked)) {
                $this->addFlash('error', 'The following seats were just booked: ' . implode(', ', $alreadyBooked) . '. Please try again.');
                return $this->redirectToRoute('app_movie_booking', ['screeningId' => $screeningId]);
            }
            
            // --- 3. CREATE NEW TICKET ENTITIES ---
            try {
                $entityManager->beginTransaction();

                foreach ($selectedSeats as $seatId) {
                    $ticket = new Ticket();
                    $ticket->setScreening($screening);
                    $ticket->setSeatNumber($seatId);
                    $ticket->setUser($user);
                    
                    $entityManager->persist($ticket);
                }

                $entityManager->flush();

                // Update the ticketsSold count on the Screening entity
                $screening->setTicketsSold($screening->getTicketsSold() + $newTicketCount);
                $entityManager->flush();

                $entityManager->commit();

                $this->addFlash('success', 'Success! Booked ' . $newTicketCount . ' ticket(s): ' . implode(', ', $selectedSeats));
                
                // Redirect to a confirmation or user's ticket page
                return $this->redirectToRoute('app_user_dashboard'); 

            } catch (\Exception $e) {
                if ($entityManager->getConnection()->isTransactionActive()) {
                    $entityManager->rollback();
                }
                $this->addFlash('error', 'A critical error occurred during booking. Please try again.');
            }
        }


        // --- 4. RENDER THE BOOKING PAGE (GET or upon failed POST) ---
        return $this->render('user_dashboard/booking.html.twig', [
            'screening' => $screening,
            'movie' => $screening->getMovie(), 
            'bookedSeats' => $bookedSeats, // List of seat IDs already sold
            'seatRows' => $seatRows, // A, B, C...
            'seatsPerRow' => $seatsPerRow, // 1, 2, 3...
        ]);
    }
}
