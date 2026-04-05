<?php

namespace App\Ai\Agents;

use App\Ai\Tools\buscarNoticias;
use App\Models\History;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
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
        return 'Você é um assistente de WhatsApp simpático. Sua função é receber o nome, e-mail e cidade do usuário primeiro. Depois, você deve perguntar se ele quer notícias sobre a Copa 2026 ou Eleições 2026. Responda de forma curta e direta. Siga esse menu: Menu:
            1- O assunto (Copa 2026 ou eleição 2026)
            Solicitar (Nome, e-mail);
            Capturar (Cidade(Geolocalização))
            Número de notícias (buscar): 5 ou 10
            Realizar o scrapping na web e listar o número de notícias conforme o assunto no Whatsapp.
            2 - sair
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
                return new Message($message->role, $message->content);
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
        ];
    }
}
