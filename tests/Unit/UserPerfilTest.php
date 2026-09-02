<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

// Teste unitario: valida so a logica dos helpers de perfil do model,
// sem banco de dados nem container do Laravel.
class UserPerfilTest extends TestCase
{
    public function test_helpers_reconhecem_o_perfil_administrador(): void
    {
        $usuario = new User(['perfil' => 'administrador']);

        $this->assertTrue($usuario->isAdministrador());
        $this->assertFalse($usuario->isFuncionario());
        $this->assertFalse($usuario->isProjetista());
    }

    public function test_helpers_reconhecem_o_perfil_funcionario(): void
    {
        $usuario = new User(['perfil' => 'funcionario']);

        $this->assertTrue($usuario->isFuncionario());
        $this->assertFalse($usuario->isAdministrador());
        $this->assertFalse($usuario->isProjetista());
    }

    public function test_helpers_reconhecem_o_perfil_projetista(): void
    {
        $usuario = new User(['perfil' => 'projetista']);

        $this->assertTrue($usuario->isProjetista());
        $this->assertFalse($usuario->isAdministrador());
        $this->assertFalse($usuario->isFuncionario());
    }
}
