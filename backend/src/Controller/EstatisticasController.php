<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;
use App\Repository\EstatisticasRepository;
use DateTimeImmutable;
use DateTimeZone;

final class EstatisticasController
{
    public function __construct(private readonly EstatisticasRepository $repository)
    {
    }

    public function index(): Response
    {
        $inicioDoMes = (new DateTimeImmutable('first day of this month midnight', new DateTimeZone('America/Sao_Paulo')))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s\Z');

        return Response::json(['data' => $this->repository->resumo($inicioDoMes)]);
    }
}
