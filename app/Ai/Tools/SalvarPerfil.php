<?php

namespace App\Ai\Tools;

use App\Models\ChatSession;
use App\Models\Whatsapp;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SalvarPerfil implements Tool
{

    protected string $whatsapp_id;

    public function __construct($whatsapp)
    {
        $this->whatsapp_id = $whatsapp;
    }
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Salva ou atualiza as informações de perfil do usuário (nome, emai, latitude e longitude ou o nome da Cidade).';
    }

    public function name(): string
    {
        return 'salvar_perfil';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        $requestArray = (array) $request;
        $args = array_values($requestArray)[0] ?? [];

        Log::info("Argumentos destrancados com sucesso: ", $args);

        // Captura o que vier explícito
        $nome = $args['nome'] ?? null;
        $email = $args['email'] ?? null;
        $latitude = $args['latitude'] ?? null;
        $longitude = $args['longitude'] ?? null;
        $cidade = $args['cidade'] ?? null;

        // Se a IA mandar tudo misturado na chave genérica "value"
        if (isset($args['value'])) {
            $valorMisturado = $args['value'];

            // O Regex escaneia a string procurando o formato exato de um e-mail
            preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $valorMisturado, $matches);
            $emailEncontrado = $matches[0] ?? null;

            if ($emailEncontrado) {
                // Achamos o e-mail! Salvamos ele limpinho.
                $email = $email ?? $emailEncontrado;
                
                // Agora "limpamos" o e-mail e vírgulas da frase original para ver se sobrou o nome
                $sobra = trim(str_replace([$emailEncontrado, ','], '', $valorMisturado));
                
                if (!empty($sobra) && empty($nome)) {
                    $nome = $sobra;
                }
            } else {
                // Se não tem @, assumimos que a IA mandou apenas o nome
                $nome = $nome ?? $valorMisturado;
            }
        }

        Log::info("Variáveis LIMPAS e prontas - Nome: " . ($nome ?? 'NULO') . " | Email: " . ($email ?? 'NULO'));

        $dadosParaSalvar = array_filter([
            'nome' => $nome,
            'email' => $email,
            'latitude' => $latitude,
            'longitude' => $longitude
        ]);

        $session = ChatSession::updateOrCreate(
            ['whatsapp' => $this->whatsapp_id], 
            $dadosParaSalvar
        );

        Log::info("Salvou no banco o Perfil com ID: " . $session->id);

        return "Informações atualizadas com sucesso para o usuário {$this->whatsapp_id}";
    }


    public function parameters(): array
    {
        // Voltamos ao formato simples, mas ensinando a IA a ser menos "exigente"
        return [
            'nome' => 'O nome do usuário (pode ser apenas o primeiro nome ou apelido)',
            'email' => 'O endereço de e-mail do usuário',
            'latitude' => 'A latitude da localização do usuário',
            'longitude' => 'A longitude da localização do usuário',
            'cidade' => 'A cidade do usuario',
        ];
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'value' => $schema->string()->required(),
        ];
    }
}
