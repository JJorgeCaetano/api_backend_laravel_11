<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Hash; // For hashing passwords

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    
  public function index(Request $request)
{
    // Pega o número de itens por página da URL (padrão: 15)
    $perPage = $request->query('per_page', 10);

    // A MÁGICA ACONTECE AQUI:
    // 1. latest() -> Ordena os usuários pela data de criação (do mais novo para o mais antigo).
    // 2. paginate() -> Pega o resultado já ordenado e o divide em páginas.
    $users = User::latest()->paginate($perPage);

    // Retorna a coleção de recursos, que o Laravel formata como JSON,
    // preservando a ordenação e os dados de paginação.
    return UserResource::collection($users);
}
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {

 // Get the validated data
        $validatedData = $request->validated();

        
        // Convert the 'name' to uppercase, handling UTF-8 characters
        $validatedData['name'] = mb_strtoupper($validatedData['name'], 'UTF-8');

        // Hash the password before saving
        $validatedData['password'] = Hash::make($validatedData['password']);


         $user = User::create($validatedData);
           

        return response()->json([
            'message' => 'Usuário criado com sucesso.',
            'data' => new UserResource($user)
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'message' => 'Usuário recuperado com sucesso.',
            'data' => new UserResource($user)
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $validatedData = $request->validated();

        // Convert name to uppercase if present in the request
        if (isset($validatedData['name'])) {
            $validatedData['name'] = mb_strtoupper($validatedData['name'], 'UTF-8');
        }

        $user->fill($validatedData); // Fill user with validated data

        // Handle password update separately if needed
        if ($request->has('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        return response()->json([
            'message' => 'Usuário atualizado com sucesso.',
            'data' => new UserResource($user)
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
   public function destroy(string $id)
    {
        // Encontra a instância do usuário pelo ID
        $user = User::find($id); // <-- Importante: use find() para obter a instância

        if (!$user) {
            return response()->json(['message' => 'Usuário não encontrado ou já excluído suavemente'], 404);
        }

        // Chama o método delete() na instância do modelo
        $user->delete(); // <-- Isso aciona o Soft Delete

        return response()->json(['message' => 'Usuário excluído suavemente com sucesso']);
    }


    public function showTrashed(string $id)
{
    $user = User::withTrashed()->find($id); // Isso vai encontrar o usuário mesmo se soft-deletado
    if (!$user) {
        return response()->json(['message' => 'User not found'], 404);
    }
    return new UserResource($user);
}

public function listTrashed()
{
    $users = User::onlyTrashed()->get(); // Lista apenas soft-deletados
    return UserResource::collection($users);
}

/**
     * Restore the specified soft-deleted resource.
     *
     * @param  string  $id  O ID do usuário a ser restaurado.
     * @return \Illuminate\Http\JsonResponse
     */
    public function restore(string $id)
    {
        // Encontra o usuário APENAS entre os soft-deletados
        $user = User::onlyTrashed()->find($id);

        if (!$user) {
            return response()->json(['message' => 'Usuário não encontrado ou não está excluído suavemente.'], 404);
        }

        $user->restore(); // Reativa o usuário

        return response()->json([
            'message' => 'Usuário reativado com sucesso!',
            'user' => new UserResource($user) // Opcional: retorna o usuário reativado
        ], 200);
    }



}