<?php

namespace App\Http\Controllers;

use App\Services\EpisodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="EpisodeController", description="API de average episodes")
 */
class EpisodeController extends Controller
{
    public function __construct(
        private EpisodeService $episodeService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/episodes/average",
     *     summary="Lista a média de avaliação dos episódios por temporada",
     *     tags={"EpisodeController"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="show_id", in="query", required=false, description="ID do TV show para filtro"),
     *     @OA\Response(
     *         response=200,
     *         description="Consulta realizada com sucesso",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="items",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="show_id", type="string", description="Id do TV show"),
     *                     @OA\Property(
     *                         property="seasons",
     *                         type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="season", type="integer", description="Temporada"),
     *                             @OA\Property(property="average_rating", type="number", format="float", description="Nota média da temporada")
     *                         )
     *                     )
     *                 )
     *             ),
     *             @OA\Property(property="total", type="integer", description="Total de registros"),
     *             @OA\Property(property="page", type="integer", description="Página atual"),
     *             @OA\Property(property="size", type="integer", description="Quantidade de registros por página")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Não autenticado"),
     *     @OA\Response(response=404, description="Nenhum episódio encontrado")
     * )
     */
    public function average(Request $request): JsonResponse{
        $result = $this->episodeService->averageRatingBySeason(
            $request->query('show_id')
        );

        return response()->json($result, 200);
    }
}
