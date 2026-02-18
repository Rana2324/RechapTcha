<?php

// ============================================
// reCAPTCHA v3 Controller (Beginner Friendly)
// ============================================
// This file handles:
// 1. Showing the form with reCAPTCHA
// 2. Checking if user is human (not a bot)

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class RecaptchaController extends AbstractController
{
    // STEP 1: Show the form page
    // URL: http://127.0.0.1:8000/
    #[Route('/', name: 'app_recaptcha_form', methods: ['GET'])]
    public function showForm(): Response
    {
        // Get the reCAPTCHA site key from .env file
        $siteKey = $this->getParameter('recaptcha.site_key');
        
        // Show the HTML form and pass the site key to it
        return $this->render('recaptcha/index.html.twig', [
            'recaptcha_site_key' => $siteKey,
        ]);
    }

    // STEP 2: When user clicks "Send" button
    // URL: http://127.0.0.1:8000/submit
    #[Route('/submit', name: 'app_recaptcha_submit', methods: ['POST'])]
    public function handleSubmit(Request $request, HttpClientInterface $httpClient): Response
    {
        // Get what user typed in the form
        $name = $request->request->get('name');
        
        // Get the reCAPTCHA token (this proves user is human)
        $recaptchaToken = $request->request->get('recaptcha_token');
        
        // Check if token is missing
        if (empty($recaptchaToken)) {
            return $this->json([
                'success' => false,
                'message' => 'No reCAPTCHA token found!'
            ]);
        }
        
        // STEP 3: Ask Google: "Is this user human or bot?"
        $googleResponse = $httpClient->request('POST', 
            'https://www.google.com/recaptcha/api/siteverify',
            [
                'body' => [
                    'secret' => $this->getParameter('recaptcha.secret'),  // Our secret key
                    'response' => $recaptchaToken,                       // User's token
                ]
            ]
        );
        
        // STEP 4: Get Google's answer
        $result = $googleResponse->toArray();
        
        // STEP 5: Check the score
        // Score 0.0 to 1.0 (higher = more likely human)
        // 0.5 or above = human, below 0.5 = might be bot
        $isHuman = $result['success'] && $result['score'] >= 0.5;
        
        if ($isHuman) {
            // ✅ PASSED - User is human!
            return $this->json([
                'success' => true,
                'message' => 'Hello ' . $name . '! You passed reCAPTCHA.',
                'score' => $result['score'],
                'token_sent_to_google' => $recaptchaToken,  // DEBUG: Show what token we sent
                'google_full_response' => $result
            ]);
        } else {
            // ❌ FAILED - Might be a bot
            return $this->json([
                'success' => false,
                'message' => 'Sorry ' . $name . ', reCAPTCHA failed.',
                'score' => $result['score'] ?? 0,
                'token_sent_to_google' => $recaptchaToken,  // DEBUG: Show what token we sent
                'google_full_response' => $result
            ]);
        }
    }
}
