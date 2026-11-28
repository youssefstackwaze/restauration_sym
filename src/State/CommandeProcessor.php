<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Commande;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class CommandeProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if (!$data instanceof Commande) {
            return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
        }

        $total = 0;

        foreach ($data->getLignes() as $ligne) {
            $plat = $ligne->getPlat();

            if (!$plat->isDisponible()) {
                throw new UnprocessableEntityHttpException(sprintf('Le plat « %s » n\'est pas disponible.', $plat->getNom()));
            }

            $ligne->setPrixUnitaire($plat->getPrix());
            $total += (float) $plat->getPrix() * $ligne->getQuantite();
        }

        $data->setClient($this->security->getUser());
        $data->setStatus('en_attente');
        $data->setReference('CMD-' . strtoupper(bin2hex(random_bytes(4))));
        $data->setTotal(number_format($total, 2, '.', ''));

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}