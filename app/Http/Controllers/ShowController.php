<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShowCreateRequest;
use App\Services\ShowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="ShowController", description="API de sincronização de TV shows")
 */
class ShowController extends Controller
{

    public function __construct(private readonly ShowService $showService){}

    /**
     * @OA\Post(
     *     path="/api/shows",
     *     summary="Sincroniza um TV show",
     *     tags={"ShowController"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/ShowCreateRequest")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="TV show sincronizado com sucesso",
     *         @OA\JsonContent(ref="#/components/schemas/ShowDTO")
     *     ),
     *     @OA\Response(response=401, description="Não autenticado"),
     *     @OA\Response(response=403, description="Acesso negado"),
     *     @OA\Response(response=404, description="Show não encontrado na TVMaze"),
     *     @OA\Response(response=409, description="Show já sincronizado")
     * )
     */
    public function store(ShowCreateRequest $request): JsonResponse
    {
        $show = $this->showService->createShow(
            $request->validated()['name']
        );

        return response()->json($show, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/shows",
     *     summary="Lista TV shows com paginação",
     *     tags={"ShowController"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="name", in="query", required=false, description="Nome do TV show para filtro"),
     *     @OA\Parameter(name="sort", in="query", required=false, description="Campo para ordenação"),
     *     @OA\Parameter(name="order", in="query", required=false, description="Direção da ordenação (asc ou desc)"),
     *     @OA\Parameter(name="size", in="query", required=false, description="Quantidade de registros por página"),
     *     @OA\Response(
     *         response=200,
     *         description="Listagem realizada com sucesso",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="items",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/ShowDTO")
     *             ),
     *             @OA\Property(property="total", type="integer", description="Total de registros"),
     *             @OA\Property(property="page", type="integer", description="Página atual"),
     *             @OA\Property(property="size", type="integer", description="Quantidade de registros por página")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Não autenticado")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->showService->listShows(
            name:  $request->query('name'),
            sort:  $request->query('sort', 'created_at'),
            order: $request->query('order', 'desc'),
            size:  (int) $request->query('size', 15),
        );

        return response()->json($result, 200);
    }
}
