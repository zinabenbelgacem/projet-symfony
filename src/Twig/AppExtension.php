<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class AppExtension extends AbstractExtension implements GlobalsInterface
{
    private $requestStack;

    public function __construct(RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
    }

    public function getGlobals(): array
    {
        $session = $this->requestStack->getSession();
        $cart = $session ? $session->get('cart', []) : [];
        $cartCount = array_sum(array_column($cart, 'quantite'));

        return [
            'cartCount' => $cartCount,
        ];
    }
}
