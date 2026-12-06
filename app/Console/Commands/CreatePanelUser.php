<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('rastler:user {email? : Email con el que entrarás al panel} {--name= : Nombre a mostrar}')]
#[Description('Crea un usuario del panel o le cambia la contraseña si ya existe')]
class CreatePanelUser extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email') ?: text('Email', required: true);
        $name = $this->option('name') ?: text('Nombre', default: 'Dani', required: true);

        $password = password('Contraseña (mínimo 12 caracteres)', required: true);
        $confirmation = password('Repite la contraseña', required: true);

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'confirmed', Password::min(12)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);

        $this->components->info($user->wasRecentlyCreated
            ? "Usuario {$email} creado. Ya puedes entrar en /panel."
            : "Contraseña de {$email} actualizada.");

        return self::SUCCESS;
    }
}
