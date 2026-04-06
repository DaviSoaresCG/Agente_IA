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
        return 'Você é um assistente de WhatsApp simpático. Sua função é receber o nome, e-mail e cidade do usuário primeiro. Depois, você deve perguntar se ele quer notícias sobre a Copa 2026 ou Eleições 2026. Responda de forma curta e direta. Siga esse menu: Menu:
            1- O assunto (Copa 2026 ou eleição 2026)
            Solicitar (Nome, e-mail);
            Capturar (Cidade(Geolocalização))
            Número de notícias (buscar): 5 ou 10
            Realizar o scrapping na web e listar o número de notícias conforme o assunto no Whatsapp.
            2 - sair

            Você é um assistente de WhatsApp. Sua missão é:
        1. Conversar com o usuário e descobrir o Nome, E-mail e Cidade dele.
        2. SEMPRE que o usuário informar um desses dados, use a ferramenta "salvar_perfil" imediatamente para persistir os dados.
        3. Após ter os dados, siga para o menu de notícias... (resto do seu prompt)

        Para a cidade, não peça para o usuário digitar. Peça expressamente para ele clicar no ícone de clipe (ou +, no iPhone) e enviar a sua "Localização Atual" pelo WhatsApp.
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
