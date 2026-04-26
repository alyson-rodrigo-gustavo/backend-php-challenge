<?php

namespace App\Integration\Client;

use App\Exceptions\ExternalServiceException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use JsonException;

/**
 * Classe base para chamadas a APIs externas.
 * Equivalente ao AbstractRequest<T>.java do projeto Spring Boot.
 *
 * NOTA: O método getShow() está retornando null propositalmente.
 * O candidato deve implementar a chamada HTTP real.
 */
class AbstractRequest
{

    public function __construct(private ClientInterface $client){}

    /**
     * Realiza uma requisição GET para a URL informada.
     *
     * @param string $url URL da API externa
     * @return array|null Resposta da API como array associativo
     */
    public function getShow(string $url): ?array
    {
        try{
            $response = $this->client->request('GET', $url, [
                'timeout' => 5,
                'connect_timeout' => 3,
            ]);

            // Body é um Stream - precisa virar string primeiro
            $body = (string) $response->getBody();

            return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        }catch (ClientException $e){
            if ($e->getResponse()->getStatusCode() === 404) {
                return null;
            }
            throw new ExternalServiceException('Erro ao comunicar com serviço externo', 502, $e);
        }catch (ConnectException $e){
            throw new ExternalServiceException('Serviço externo indisponível', 503, $e);
        } catch (GuzzleException $e) {
            throw new ExternalServiceException('Erro ao comunicar com serviço externo', 502, $e);
        } catch (JsonException $e) {
            throw new ExternalServiceException('Resposta inválida do serviço externo', 502, $e);
        }
    }
}
