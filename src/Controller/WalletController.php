<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\TransactionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/wallet')]
#[IsGranted('ROLE_USER')]
class WalletController extends AbstractController
{
    #[Route('', name: 'app_wallet_index')]
    public function index(TransactionRepository $transactionRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $wallet = $user->getWallet();
        $transactions = $wallet ? $transactionRepository->findBy(['wallet' => $wallet], ['createdAt' => 'DESC']) : [];

        return $this->render('wallet/index.html.twig', [
            'wallet' => $wallet,
            'transactions' => $transactions,
        ]);
    }
}
