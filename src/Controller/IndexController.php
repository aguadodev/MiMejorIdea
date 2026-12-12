<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\InteresesType;
use App\Service\PanelControl;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class IndexController extends AbstractController
{
    #[Route('/', name: 'app_index')]
    public function index(): Response
    {
        return $this->render('index/index.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * Panel de control: datos del usuario, «Mis intereses», un bloque por cada
     * funcionalidad activada y, para el administrador, la administración.
     */
    #[IsGranted('ROLE_USER')]
    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET', 'POST'])]
    public function dashboard(Request $request, PanelControl $panel, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $intereses = $this->createForm(InteresesType::class, $user, ['action' => $this->generateUrl('app_dashboard')]);
        $intereses->handleRequest($request);
        if ($intereses->isSubmitted() && $intereses->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Intereses guardados.');

            return $this->redirectToRoute('app_dashboard', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('index/dashboard.html.twig', [
            'intereses' => $intereses,
            'bloques' => $panel->bloques($user),
            'administracion' => $user->esAdmin() ? $panel->administracion() : null,
        ]);
    }

    #[Route('/calendar', name: 'app_calendar')]
    public function calendar(): Response
    {
        return $this->render('index/calendar.html.twig');
    }    

    #[Route('/about', name: 'app_about')]
    public function about(): Response
    {
        return $this->render('index/about.html.twig', [
            'controller_name' => 'AboutController',
        ]);
    }

    #[Route('/terms', name: 'app_terms')]
    public function terms(): Response
    {
        return $this->render('index/terms.html.twig');
    }

    #[Route('/how', name: 'app_how')]
    public function how(): Response
    {
        return $this->render('index/how.html.twig');
    }



    /*#[Route('/mail', name: 'app_mail')]
    public function sendEmail(MailerInterface $mailer): Response
    {
        $email = (new Email())
            ->from('hello@example.com')
            ->to('aguadoaudiovisual@gmail.com')
            //->cc('cc@example.com')
            //->bcc('bcc@example.com')
            //->replyTo('fabien@example.com')
            //->priority(Email::PRIORITY_HIGH)
            ->subject('Enviando correo de prueba desde la aplicación!')
            ->text('Contenido en texto plano!')
            ->html('<p>Contenido en formato HTML. Se pueden aplicar plantillas Twig para mayor flexibilidad y reutilización</p>');


        $mailer->send($email);

        dd($email);
    }*/
}
