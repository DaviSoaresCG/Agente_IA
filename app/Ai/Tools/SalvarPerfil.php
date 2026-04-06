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
        $nome = $args['nome'] ?? $args['Nome'] ?? null;
        $email = $args['email'] ?? $args['Email'] ?? $args['E-mail'] ?? null;
        $latitude = $args['latitude'] ?? $args['Latitude'] ?? null;
        $longitude = $args['longitude'] ?? $args['Longitude'] ?? null;
        $cidade = $args['cidade'] ?? $args['Cidade'] ?? null;

        // 2. Se a IA mandar tudo misturado na chave genérica "value"
        if (isset($args['value'])) {
            $valorMisturado = $args['value'];

            // Extração Cirúrgica do E-mail
            preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $valorMisturado, $matchEmail);
            $email = $email ?? $matchEmail[0] ?? null;

            // Extração Cirúrgica do Nome (Procura pela etiqueta "Nome:")
            preg_match('/Nome:\s*([^,;\n]+)/i', $valorMisturado, $matchNome);
            $nome = $nome ?? (isset($matchNome[1]) ? trim($matchNome[1]) : null);

            // Extração Cirúrgica da Cidade
            preg_match('/(?:Cidade|Localização):\s*([^,;\n]+)/i', $valorMisturado, $matchCidade);
            $cidade = $cidade ?? (isset($matchCidade[1]) ? trim($matchCidade[1]) : null);

            // Fallback de segurança se a IA não mandar etiquetas, apenas o texto puro
            if (empty($nome) && !empty($valorMisturado) && !str_contains($valorMisturado, ':')) {
                $nome = trim($valorMisturado);
            }
        }

        Log::info("Variáveis LIMPAS - Nome: " . ($nome ?? 'NULO') . " | Email: " . ($email ?? 'NULO') . " | Cidade: " . ($cidade ?? 'NULO'));

        // 3. Montando os dados corretamente (Corrigido: Adicionando a cidade aqui!)
        $dadosParaSalvar = array_filter([
            'nome' => $nome,
            'email' => $email,
            'cidade' => $cidade, // Agora sim o Laravel vai salvar!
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
