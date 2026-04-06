<?php

namespace App\Http\Controllers;

use App\Ai\Agents\Whatsapp;
use App\Models\ChatSession;
use App\Models\History;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Ai;

class WhatsappController extends Controller
{

    public function receberMensagem(Request $request)
    {
        $texto = $request->input('Body'); 
        $telefoneRemetente = $request->input('From'); 

        Log::info("Mensagem do Twilio de {$telefoneRemetente}: {$texto}");

        if ($request->has('Latitude') && $request->has('Longitude')) {
            $lat = $request->input('Latitude');
            $lon = $request->input('Longitude');
            
            $cidade = $this->descobrirCidadePorGeolocalizacao($lat, $lon);
            
            $texto = "Eu enviei minha geolocalização. Minha cidade é: " . $cidade;
    }


       // $sessao = ChatSession::firstOrCreate(['whatsapp' => $telefoneRemetente]);
        // $respostaIA = SeuAgentePrism::processar($texto, $sessao);
        // ====================================================================

        // Simulando a resposta gerada pela IA para o teste:
        $agente  = new Whatsapp($telefoneRemetente);
        $mensagemDeResposta = $agente->prompt($texto);

        $mensagemGerada = (string) $mensagemDeResposta;
        Log::info($mensagemGerada);

        // 3. Envia a resposta de volta
        $this->enviarParaWhatsApp($telefoneRemetente, $mensagemGerada);
        History::create([
            'whatsapp_id' => $telefoneRemetente,
            'text' => $texto,
            'who' => 'user',
        ]);

        History::create([
            'whatsapp_id' => $telefoneRemetente,
            'text' => $mensagemGerada,
            'who' => 'agent',
        ]);

        // 4. Retorna 200 OK vazio para o Twilio saber que deu tudo certo
        return response('', 200);
    }

    // Método privado para lidar com a API de envio do Twilio
    private function enviarParaWhatsApp($numeroDestino, $mensagem)
    {
        $sid = env('TWILIO_SID');
        $token = env('TWILIO_TOKEN');
        $numeroTwilio = env('TWILIO_WHATSAPP_NUMBER');

        $resposta = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $numeroTwilio,
                'To' => $numeroDestino, 
                'Body' => $mensagem
            ]);

        if ($resposta->failed()) {
            Log::error("Erro ao enviar pelo Twilio: " . $resposta->body());
        }
    }

    private function descobrirCidadePorGeolocalizacao($lat, $lon)
    {
        //api do OpenStreetMAp
        $url = "https://nominatim.openstreetmap.org/reverse?lat={$lat}&lon={$lon}&format=json";
        $resposta = Http::withHeaders([
            'User-Agent' => 'BotLaravelTeste/1.0'
        ])->get($url);

        if($resposta->successful()){
            $dados = $resposta->json();

            $endereco = $dados['address'] ?? [];
            return $endereco['city'] ?? $endereco['town'] ?? $endereco['village'] ?? 'Cidade desconhecida';
        }
        return "Nao foi possivel identificar a cidade";
    }
}
