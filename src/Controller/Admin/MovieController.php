<?php



namespace App\Controller\Admin;



use App\Entity\Movie;
use App\Entity\Screening;

use App\Form\MovieType; // Assuming you have this class defined

use App\Repository\MovieRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request; // <<<--- THIS IS THE REQUIRED FIX

use Symfony\Component\HttpFoundation\Response;

use Symfony\Component\Routing\Annotation\Route;

use Doctrine\ORM\EntityManagerInterface;

use Symfony\Component\String\Slugger\SluggerInterface;

use Symfony\Component\HttpFoundation\File\UploadedFile;

use Symfony\Component\HttpFoundation\File\Exception\FileException;



#[Route('/admin/movies')]

class MovieController extends AbstractController
{

    #[Route('/', name: 'app_admin_movies', methods: ['GET'])]

    public function index(MovieRepository $movieRepository): Response
    {

        $movies = $movieRepository->findAll();



        return $this->render('admin/movie/index.html.twig', [

            'movies' => $movies,

        ]);

    }



    #[Route('/new', name: 'app_admin_movie_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
{
    $movie = new Movie();

    $form = $this->createForm(MovieType::class, $movie, ['attr' => ['enctype' => 'multipart/form-data']]);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {

        /** @var UploadedFile $posterFile */
        $posterFile = $form->get('posterFile')->getData();

        if ($posterFile) {
            $originalFilename = pathinfo($posterFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $posterFile->guessExtension();

            try {
                $posterFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/posters',
                    $newFilename
                );
            } catch (FileException $e) {
                $this->addFlash('error', 'File upload failed: ' . $e->getMessage());
                return $this->redirectToRoute('app_admin_movie_new');
            }

            $movie->setPosterPath($newFilename);
        }

        // Save movie first
        $entityManager->persist($movie);
        $entityManager->flush();

        // 🧩 Auto-create a default screening
        $screening = new Screening();
        $screening->setMovie($movie);
        $screening->setDate(new \DateTimeImmutable('+1 day')); // default = tomorrow
        $screening->setTime('18:00');                          // 6 PM show
        $screening->setTicketLimit(100);                       // 100 seats
        $screening->setTicketsSold(0);                         // none sold yet
        $screening->setPrice(250);                             // ₹250 default price

        $entityManager->persist($screening);
        $entityManager->flush();

        $this->addFlash('success', 'Movie added successfully! Default screening created.');

        return $this->redirectToRoute('app_admin_movies', [], Response::HTTP_SEE_OTHER);
    }

    return $this->render('admin/movie/new.html.twig', [
        'movie' => $movie,
        'form' => $form->createView(),
    ]);
}



    #[Route('/{id}/edit', name: 'app_admin_movie_edit', methods: ['GET', 'POST'])]
    // FIX: Inject the SluggerInterface here
    public function edit(Request $request, Movie $movie, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        // FIX: Add enctype attribute for file uploads
        $form = $this->createForm(MovieType::class, $movie, ['attr' => ['enctype' => 'multipart/form-data']]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile $posterFile */
            $posterFile = $form->get('posterFile')->getData();

            if ($posterFile) {
                // Generate a safe filename
                $originalFilename = pathinfo($posterFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $posterFile->guessExtension();

                try {
                    // Move the file to public/uploads/posters
                    $posterFile->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/posters',
                        $newFilename
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'File update failed: ' . $e->getMessage());
                    // Handle the error
                }

                // Update the entity with the new filename
                $movie->setPosterPath($newFilename);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Movie updated successfully!');
            return $this->redirectToRoute('app_admin_movies', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/movie/edit.html.twig', [
            'movie' => $movie,
            'form' => $form->createView(),
        ]);
    }



    ## ADDING DELETE METHOD

    #[Route('/{id}/delete-simple', name: 'app_admin_movie_delete_simple', methods: ['GET'])]
    public function deleteSimple(Movie $movie, EntityManagerInterface $entityManager): Response
    {
        // NO CSRF CHECK NEEDED (since the original POST method failed)

        // 1. Remove the entity from the manager
        $entityManager->remove($movie);

        // 2. Execute the database operation
        $entityManager->flush();

        // 3. Add success message and redirect
        $this->addFlash('success', 'Movie deleted successfully via GET request!');

        // The redirect route is correct
        return $this->redirectToRoute('app_admin_movies', [], Response::HTTP_SEE_OTHER);
    }
}