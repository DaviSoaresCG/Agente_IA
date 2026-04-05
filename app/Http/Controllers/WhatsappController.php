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
        // 1. O Twilio manda a mensagem no campo 'Body' e o número no 'From'
        $texto = $request->input('Body'); 
        $telefoneRemetente = $request->input('From'); // Vem no formato "whatsapp:+55119..."

        Log::info("Mensagem do Twilio de {$telefoneRemetente}: {$texto}");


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
            'who' => 'user'
        ]);

        History::create([
            'whatsapp_id' => $telefoneRemetente,
            'text' => $mensagemGerada,
            'who' => 'agent'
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
}
