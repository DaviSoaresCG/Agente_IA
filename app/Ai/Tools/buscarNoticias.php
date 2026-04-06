<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class buscarNoticias implements Tool
{

    public function name(): string
    {
        return "buscar_noticias";
    }
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Busca as últimas notícias reais sobre um assunto específico. Use esta ferramenta quando o usuário pedir para ler notícias. Retorna o título, o resumo e o link das matérias.';
    }

    public function parameters(): array
    {
        return [
            'assunto' => 'O tema da noticia que o usuario quer (copa do mundo ou eleições 2026, apenas)',
            'quantidade' => 'A quantidade de noticias do assunto (5 ou 10, apenas)'
        ];
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        $requestArray = (array) $request;
        $args = array_values($requestArray)[0] ?? [];

        $assunto = $args['assunto'] ?? $args['Assunto'] ?? '';
        // Se a IA não mandar quantidade, buscamos 3 por padrão
        $quantidade = $args['quantidade'] ?? $args['Quantidade'] ?? 3; 

        Log::info("Iniciando busca de notícias. Assunto: {$assunto} | Quantidade: {$quantidade}");

        try {
            // Chamada para a API gratuita de notícias do IBGE
            $response = Http::timeout(10)->get('https://servicodados.ibge.gov.br/api/v3/noticias/', [
                'busca' => $assunto,
                'qtd' => $quantidade
            ]);

            if ($response->failed()) {
                Log::error("Erro na API do IBGE: " . $response->body());
                return "Desculpe, a fonte de notícias está fora do ar no momento.";
            }

            $noticias = $response->json('items');

            if (empty($noticias)) {
                return "Não encontrei nenhuma notícia recente sobre o assunto: {$assunto}.";
            }

            // Vamos montar um "relatório" em texto para a IA ler e repassar ao usuário
            $resultado = "Aqui estão as notícias encontradas sobre '{$assunto}':\n\n";

            foreach ($noticias as $index => $noticia) {
                $numero = $index + 1;
                $resultado .= "Notícia {$numero}:\n";
                $resultado .= "Título: " . $noticia['titulo'] . "\n";
                $resultado .= "Resumo: " . $noticia['introducao'] . "\n";
                $resultado .= "Link: " . $noticia['link'] . "\n\n";
            }

            Log::info("Notícias encontradas e enviadas para a IA formular a resposta.");
            
            // Retorna o texto formatado para a IA
            return $resultado;

        } catch (\Exception $e) {
            Log::error("Erro ao buscar notícias: " . $e->getMessage());
            return "Houve um erro interno ao tentar buscar as notícias.";
        }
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
