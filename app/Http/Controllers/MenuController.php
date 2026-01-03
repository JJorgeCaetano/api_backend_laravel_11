<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class MenuController extends Controller
{
    /**
     * Retorna a lista de menus e seus itens formatados em JSON, com base na permissão do usuário.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMenus()
    {
        $user = Auth::user();

        // 1. Verifica se o usuário está autenticado
        if (!$user) {
            return response()->json(['message' => 'Não autenticado.'], 401);
        }

        // 2. Consulta otimizada: busca os menus e itens baseados nas permissões do usuário
        $rawItems = DB::table('tb_permissoes as p')
            ->select(
                'm.menu_key',
                'm.name as menu_name',
                'm.landing_page',
                'mi.id as item_id',
                'mi.parent_id',
                'mi.name as item_name',
                'mi.redirect',
                'mi.order_index'
            )
            ->join('tb_menus as m', 'p.menu_id', '=', 'm.id')
            ->join('tb_menu_items as mi', 'm.id', '=', 'mi.menu_id')
            ->where('p.user_id', $user->id)
            ->where('p.status', true)
            ->orderBy('m.id')
            ->orderBy('mi.order_index')
            ->get();
        
        // Retorna um array vazio se não houver menus permitidos
        if ($rawItems->isEmpty()) {
            return response()->json([]);
        }

        // 3. Organiza os itens por parent_id para construir a árvore
        $itemsByParent = [];
        foreach ($rawItems as $item) {
            $parentId = $item->parent_id ?? 0;
            if (!isset($itemsByParent[$parentId])) {
                $itemsByParent[$parentId] = [];
            }
            $itemsByParent[$parentId][] = $item;
        }

        // 4. Função recursiva para construir a árvore de menus
        $buildTree = function ($parentId) use (&$buildTree, &$itemsByParent) {
            $tree = [];
            if (!isset($itemsByParent[$parentId])) {
                return $tree;
            }

            foreach ($itemsByParent[$parentId] as $item) {
                $itemData = [
                    'id' => $item->item_id,
                    'name' => $item->item_name,
                    'redirect' => $item->redirect,
                ];

                $children = $buildTree($item->item_id);
                if (!empty($children)) {
                    $itemData['children'] = $children;
                }
                $tree[] = $itemData;
            }
            return $tree;
        };

        // 5. Conecta a árvore à estrutura principal de menus
        $formattedMenus = [];
        foreach (($itemsByParent[0] ?? []) as $topLevelItem) {
            $menuKey = $topLevelItem->menu_key;

            if (!isset($formattedMenus[$menuKey])) {
                $formattedMenus[$menuKey] = [
                    'name' => $topLevelItem->menu_name,
                    'landingPage' => $topLevelItem->landing_page,
                    'items' => [],
                ];
            }

            $menuItem = [
                'id' => $topLevelItem->item_id,
                'name' => $topLevelItem->item_name,
                'redirect' => $topLevelItem->redirect,
            ];

            $children = $buildTree($topLevelItem->item_id);
            if (!empty($children)) {
                $menuItem['children'] = $children;
            }
            $formattedMenus[$menuKey]['items'][] = $menuItem;
        }

        return response()->json($formattedMenus);
    }
}