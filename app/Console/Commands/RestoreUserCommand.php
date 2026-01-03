<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User; // Importe o modelo User

class RestoreUserCommand extends Command
{
    protected $signature = 'user:restore {id}'; // Define o comando e um argumento ID
    protected $description = 'Restore a soft-deleted user by ID.';

    public function handle()
    {
        $userId = $this->argument('id'); // Pega o ID passado como argumento

        $user = User::onlyTrashed()->find($userId);

        if ($user) {
            $user->restore();
            $this->info("Usuário com ID {$userId} reativado com sucesso!");
        } else {
            $this->error("Usuário com ID {$userId} não encontrado ou não estava soft-deletado.");
        }
    }
}
