<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotGibberish implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // 1. Verificar repetição excessiva de qualquer caractere (ex: 'aaaaaa' ou '888888')
        // Este regex procura por qualquer caractere (.) que se repete (\1) 4 ou mais vezes seguidas ({4,})
        if (preg_match('/(.)\1{4,}/', $value)) {
            $fail('O campo :attribute parece conter caracteres repetidos em excesso.');
            return;
        }

        // Separa o nome em palavras para analisar cada uma
        $words = explode(' ', $value);

        foreach ($words as $word) {
            // Ignora palavras muito curtas
            if (strlen($word) < 2) {
                continue;
            }

            // 2. Verificar se a palavra é composta de apenas um único caractere repetido (ex: "xxxx", "bbb")
            // `count_chars($word, 1)` retorna um array com a contagem de cada caractere.
            // Se o tamanho desse array for 1 e a palavra tiver mais de 2 letras, é um padrão como "aaaa".
            if (count(array_unique(str_split($word))) === 1 && strlen($word) > 2) {
                 $fail('O campo :attribute parece conter palavras com caracteres repetidos.');
                 return;
            }

            // 3. Verificar se palavras longas não possuem vogais (ex: "bcdfgh")
            // `preg_match('/[aeiouáéíóúâêôãõ]/i', $word)` verifica a existência de vogais (insensível a maiúsculas)
            if (strlen($word) > 4 && !preg_match('/[aeiouáéíóúâêôãõ]/i', $word)) {
                $fail('O campo :attribute parece conter sequências de caracteres inválidas.');
                return;
            }
        }
    }
}