<?php

namespace App\Ai\Agents;

use App\Ai\Tools\buscarNoticias;
use App\Ai\Tools\SalvarPerfil;
use App\Models\History;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\WebSearch;
use Stringable;

class Whatsapp implements Agent, Conversational, HasTools
{
    use Promptable;
    protected string $whatsapp;

    public function __construct(string $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return 'Você é um assistente de WhatsApp simpático. Sua função é mandar um menu com duas opções, se ele selecionar a primeira opção, pegue o nome, email e a cidade dele primeiro. Depois, você deve perguntar se ele quer notícias sobre a Copa 2026 ou Eleições 2026. Responda de forma curta e direta. Siga esse menu: Menu:
            1- O assunto (Copa 2026 ou eleição 2026)
            -   Solicitar (Nome, e-mail e localização);
            -   Número de notícias (buscar): 5 ou 10
            2 - sair

            Regras:
        1. Após ter o usuario ter dito que quer a opção 1, pegue os dados dele como disse antes e use a ferramenta "salvar_perfil" para salvar todos os dados dele.
        2. Quando o usuario decidir qual noticia e quantas vai querer, use a ferramenta "buscar_noticias" para pegar as noticias.
        3. Nao exeda a quantidade de 1600 caracteres por mensagem, esse é o limite.
        4. Para a cidade, não peça para o usuário digitar. Peça expressamente para ele clicar no ícone de clipe (ou +, no iPhone) e enviar a sua "Localização Atual" pelo WhatsApp.

        Quando for retornar as noticias, cuidado para a mensagem nao exeder 1600 caracteres, esse é o limite por mensagem.
';
    }

    

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return History::where('whatsapp_id', $this->whatsapp)
            ->latest()
            ->limit(50)
            ->get()
            ->reverse()
            ->map(function ($message){
                $role = $message->who === 'agent' ? 'assistant' : $message->who;
                return new Message($role, $message->text);
            })->all();
    }

    /**
     * Get the tools available to the agent.
     *
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [
            new buscarNoticias,
            new SalvarPerfil($this->whatsapp),
        ];
    }
}
