# Generador de código de tres direcciones para Pascal

Una expresión como `a + b * c` se divide en operaciones sencillas. El generador guarda primero el producto en una variable temporal y después lo suma a `a`. Así se puede seguir el orden de evaluación que emplea un compilador.

[Probar el generador de código](https://generador-tac-pascal.onrender.com/)

[![Compilación de un programa Pascal en el simulador](capturas/compilacion-pascal.png)](https://generador-tac-pascal.onrender.com/)

[Ver el ejemplo en modo claro](capturas/modo-claro.png)

## Disponibilidad de la demo

La primera carga puede tardar cerca de un minuto si el servicio ha estado inactivo.

## Ejecución local

Desde la raíz del repositorio, inicia PHP 8 con `php -S 127.0.0.1:8000 -t Generador-TAC-Pascal`. Abre [el simulador](http://127.0.0.1:8000/) y carga un [ejercicio de Pascal](Generador-TAC-Pascal/generador_tac/Ejercicios/ejercicio_01.pas). Compara cada instrucción con la [estructura del generador](Generador-TAC-Pascal/README.md).

## Equipo Penguin

| Integrante | Participación |
| --- | --- |
| Pedro Cauich Pat | Lógica del servidor y generación de código |
| Brenda Chan Xooc | Interfaz y experiencia de uso |
| Danneshe Corona Noh | Pruebas de diagnóstico |
| Karla Cristina Pat Canche | Documentación técnica y manual de usuario |

Lenguajes y Autómatas II, grupo 6.º C del Instituto Tecnológico Superior de Valladolid. Docente José Leonel Pech May.

Copyright 2026, Equipo Penguin.
