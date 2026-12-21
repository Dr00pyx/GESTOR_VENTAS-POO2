# Diagramas de Clases UML — CyberCore Hardware (POO2)

Esta carpeta contiene los diagramas UML en formato **PlantUML (`.puml`)**, fieles al 100% con el código fuente en `src/`:

| Archivo | Alcance del Diagrama |
|---|---|
| `00_diagrama_completo_poo2.puml` | Diagrama maestro consolidado con todos los paquetes y relaciones |
| `01_arquitectura_general_capas.puml` | Arquitectura por capas (Vistas -> Controladores -> Facade -> Patrones -> Repositorios -> Dominio) |
| `02_dominio_entidades_enums.puml` | Entidades (`EntidadBase`), Enums con máquina de estados, Traits y cardinalidades |
| `03_jerarquia_excepciones_core.puml` | Jerarquía completa de excepciones (`AppException`), `Singleton` y `ContenedorServicios` |
| `04_patron_observer_y_command.puml` | Patrones **Observer** (7 eventos, 4 observadores) y **Command (+ Memento)** (14 comandos) |
| `05_patrones_strategy_factory_builder.puml` | Patrones **Strategy** (Descuento, Envío, Pago), **Factory Method** y **Builder** |
| `06_repositorios_servicios_controladores.puml` | Patrón **Repository**, **Facade**, Servicios y Controladores MVC |

---

## Cómo visualizarlos o exportarlos a PNG / SVG

### Opción 1: En VS Code / Cursor / Antigravity
1. Instala la extensión **PlantUML** (`jebbs.plantuml`).
2. Abre cualquier archivo `.puml` de esta carpeta.
3. Presiona **`Alt + D`** para ver la vista previa interactiva, o clic derecho -> **Export Current Diagram** (PNG / SVG / PDF).

### Opción 2: En línea (sin instalar nada)
1. Abre [https://www.plantuml.com/plantuml/uml](https://www.plantuml.com/plantuml/uml).
2. Copia y pega el contenido del `.puml` que quieras renderizar y descárgalo en PNG o SVG.

### Opción 3: Si quieres pasarlos a StarUML
- **Con plugin:** En StarUML abre `Tools -> Extension Manager`, busca e instala la extensión de soporte **PlantUML** para importar o sincronizar los `.puml`.
- **De forma manual guiada:** Usa cada archivo `.puml` como referencia exacta de paquetes, estereotipos (`<<interface>>`, `<<abstract>>`, `<<enum>>`, `<<Singleton>>`), atributos/métodos con su visibilidad (`+` público, `#` protegido, `-` privado) y conectores UML (`Generalization`, `InterfaceRealization`, `Composition`, `Aggregation`, `Association`, `Dependency`).
