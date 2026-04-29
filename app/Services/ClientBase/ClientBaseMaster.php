<?php

namespace App\Services\ClientBase;

/**
 * @deprecated REMOVIDO: ClientBaseMaster foi completamente removido da arquitetura.
 *
 * Cada usuário agora gerencia seu próprio token ClientBase armazenado em users.clientbase_api_token.
 * Não há mais conta "MASTER" compartilhada entre todos os usuários.
 *
 * Todos os dados (clientes, cobranças, saques, carteira, contas bancárias) estão isolados por usuário.
 *
 * Se você importava ClientBaseMaster de algum lugar, remova o import e ajuste a lógica para:
 * - Usar $user->clientbase_api_token para obter o token do usuário
 * - Usar ClientBaseService::requestWithUser($user, ...) para fazer requisições
 * - Verificar canSyncChargesToClientBase() no modelo User para saber se o usuário tem tudo configurado
 */
final class ClientBaseMaster
{
    public function __construct()
    {
        throw new \RuntimeException('ClientBaseMaster foi removido. Use tokens por usuário: $user->clientbase_api_token');
    }
}
