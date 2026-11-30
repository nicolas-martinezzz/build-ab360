<?php
declare(strict_types=1);

/**
 * First content of the database, inserted once by contentEnsureSchema().
 *
 * The first five entries are the eBook and the articles the site carried in
 * src/content/articles until the content moved to the panel, unchanged, so
 * the live site shows the same thing after the migration. The last one is
 * "Nadie transforma el sector solo", loaded as a draft from the client's
 * mockup for the team to review, date and publish.
 */

if (realpath((string)($_SERVER["SCRIPT_FILENAME"] ?? "")) === __FILE__) {
    http_response_code(404);
    exit;
}

return json_decode(<<<'JSON'
[
  {
    "slug": "ab360-ebook",
    "type": "ebook",
    "status": "published",
    "published_at": "2026-06-04",
    "reading_time_min": 0,
    "categories": [
      "datos",
      "sostenibilidad",
      "estrategia"
    ],
    "featured": false,
    "sort_order": 0,
    "cover_src": "/images/resources/ebook-cover.jpg",
    "pdf_src": "/pdfs/ab360-ebook.pdf",
    "author_name": "Equipo AB360",
    "author_role": "Yutopias Systems",
    "author_photo": "",
    "author_linkedin": "",
    "translations": {
      "es": {
        "title": "Adiós a los Silos: La Integración de Datos como Imperativo Estratégico en la Edificación",
        "kicker": "",
        "excerpt": "Descarga gratis nuestra guía y descubre por qué la fragmentación de la información ya no es solo una ineficiencia operativa, sino la barrera que separa a quienes liderarán el sector de quienes quedarán relegados.",
        "seo_title": "Ebook gratuito: Integración de datos en edificación | AB360",
        "seo_description": "Descarga la guía de AB360 para desmantelar los silos de información y convertir los datos fragmentados en una única fuente de verdad a lo largo del ciclo de vida del edificio.",
        "cover_alt": "Ebook — Adiós a los Silos: La Integración de Datos como Imperativo Estratégico en la Edificación",
        "cover_caption": "",
        "blocks": [
          {
            "type": "heading",
            "level": 2,
            "text": "¿Qué encontrarás en esta guía?"
          },
          {
            "type": "paragraph",
            "text": "El sector de la edificación es la orquestación más compleja de disciplinas y actores. Pero esa complejidad lleva décadas paralizada por un mismo problema: los datos viven en sistemas dispares, formatos incompatibles y silos organizativos. Esta guía parte de ese diagnóstico y traza la salida."
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Por qué el modelo de silos tiene un coste oculto —retrabajos, duplicidad y sobrecostes— que rara vez se mide",
              "Qué es realmente la integración de datos: del CDE y el PIM a la «única fuente de verdad»",
              "Cómo BIM, PIM e IoT se combinan en un ecosistema digital vivo",
              "El valor transversal a lo largo del ciclo de vida: promoción, diseño, construcción y operación",
              "Cómo la IA convierte los datos integrados en decisiones predictivas y prescriptivas"
            ]
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Para quién es esta guía"
          },
          {
            "type": "paragraph",
            "text": "Está pensada para promotores, constructoras, ingenierías, arquitectos y Facility Managers que sienten en el día a día el coste de la información fragmentada: el ROI difícil de justificar, las fuentes inconsistentes, el mantenimiento reactivo."
          },
          {
            "type": "callout",
            "text": "Esta guía no es teoría tecnológica. Es el marco que explica por qué la integración de datos ha dejado de ser una opción futurista para convertirse en una condición de supervivencia competitiva."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El punto de partida"
          },
          {
            "type": "paragraph",
            "text": "La visión ideal del sector es un flujo de información lineal y colaborativo. La realidad es un laberinto: la experiencia de proyectos pasados rara vez se capitaliza, y cada decisión tomada con datos incompletos se paga más tarde. Desmantelar los silos no es un proyecto de software más; es un cambio de paradigma."
          },
          {
            "type": "quote",
            "text": "En la edificación, los datos fragmentados no son una ineficiencia operativa más — son la herencia tóxica de una era que ya no se puede sostener.",
            "attribution": ""
          }
        ]
      },
      "en": {
        "title": "Goodbye Silos: Data Integration as a Strategic Imperative in Construction",
        "kicker": "",
        "excerpt": "Download our free guide and discover why data fragmentation is no longer just an operational inefficiency, but the barrier separating those who will lead the sector from those who will fall behind.",
        "seo_title": "Free Ebook: Data Integration in Construction | AB360",
        "seo_description": "Download AB360's guide to dismantling information silos and turning fragmented data into a single source of truth across the building lifecycle.",
        "cover_alt": "Ebook — Adiós a los Silos: La Integración de Datos como Imperativo Estratégico en la Edificación",
        "cover_caption": "",
        "blocks": [
          {
            "type": "heading",
            "level": 2,
            "text": "What will you find in this guide?"
          },
          {
            "type": "paragraph",
            "text": "The construction sector is the most complex orchestration of disciplines and stakeholders. But that complexity has been paralysed for decades by the same problem: data lives in disparate systems, incompatible formats and organisational silos. This guide starts from that diagnosis and maps the way out."
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Why the silo model carries a hidden cost — rework, duplication and overruns — that is rarely measured",
              "What data integration really means: from CDE and PIM to a 'single source of truth'",
              "How BIM, PIM and IoT combine into a living digital ecosystem",
              "The cross-cutting value across the lifecycle: development, design, construction and operations",
              "How AI turns integrated data into predictive and prescriptive decisions"
            ]
          },
          {
            "type": "callout",
            "text": "This guide is not technology theory. It is the framework that explains why data integration has stopped being a futuristic option and become a condition for competitive survival."
          }
        ]
      },
      "ca": {
        "title": "Adéu als Silotis: La Integració de Dades com a Imperatiu Estratègic en l'Edificació",
        "kicker": "",
        "excerpt": "Descarrega gratis la nostra guia i descobreix per què la fragmentació de la informació ja no és només una ineficiència operativa, sinó la barrera que separa els que lideraran el sector dels que quedaran relegats.",
        "seo_title": "Ebook gratuït: Integració de dades en edificació | AB360",
        "seo_description": "Descarrega la guia d'AB360 per desmantellar els silos d'informació i convertir les dades fragmentades en una única font de veritat al llarg del cicle de vida de l'edifici.",
        "cover_alt": "Ebook — Adiós a los Silos: La Integración de Datos como Imperativo Estratégico en la Edificación",
        "cover_caption": "",
        "blocks": [
          {
            "type": "heading",
            "level": 2,
            "text": "Què trobaràs en aquesta guia?"
          },
          {
            "type": "paragraph",
            "text": "El sector de l'edificació és l'orquestració més complexa de disciplines i actors. Però aquesta complexitat porta dècades paralitzada pel mateix problema: les dades viuen en sistemes dispars, formats incompatibles i sitges organitzatives. Aquesta guia parteix d'aquest diagnòstic i traça la sortida."
          },
          {
            "type": "callout",
            "text": "Aquesta guia no és teoria tecnològica. És el marc que explica per què la integració de dades ha deixat de ser una opció futurista per convertir-se en una condició de supervivència competitiva."
          }
        ]
      }
    }
  },
  {
    "slug": "gemelo-digital-semantico",
    "type": "article",
    "status": "published",
    "published_at": "2025-12-05",
    "reading_time_min": 8,
    "categories": [
      "tecnologia",
      "datos"
    ],
    "featured": false,
    "sort_order": 0,
    "cover_src": "/images/articles/gemelo-digital-semantico.jpg",
    "pdf_src": "",
    "author_name": "Eduardo Núñez",
    "author_role": "COO de yutopias systems",
    "author_photo": "",
    "author_linkedin": "",
    "translations": {
      "es": {
        "title": "¿Dispone su activo de un Gemelo Digital Semántico? El estándar que viene",
        "kicker": "",
        "excerpt": "El gemelo digital ya no es una promesa tecnológica — es una infraestructura operativa real. Pero hay una diferencia crítica entre un modelo 3D digital y un gemelo digital semántico. Esa diferencia es lo que determina su valor real.",
        "seo_title": "Gemelo Digital Semántico en edificación | AB360 Blog",
        "seo_description": "Descubre qué es el gemelo digital semántico, por qué va más allá del BIM y el modelado 3D, y cómo está transformando la gestión de activos en el sector de la edificación.",
        "cover_alt": "Modelo 3D de edificio con capas de datos superpuestas",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "El término 'gemelo digital' lleva años circulando en el sector de la edificación. Se usa para describir desde un modelo BIM actualizado hasta sistemas de monitorización en tiempo real. El problema es que la ambigüedad del término esconde una diferencia crítica que determina el valor real de la tecnología."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "La diferencia entre un modelo digital y un gemelo semántico"
          },
          {
            "type": "paragraph",
            "text": "Un modelo digital del edificio — sea BIM, CAD o cualquier representación geométrica — captura la geometría y los atributos estáticos del activo. Es una fotografía muy detallada. Útil para diseño y documentación. Pero no para decisiones operativas."
          },
          {
            "type": "paragraph",
            "text": "Un gemelo digital semántico es fundamentalmente diferente. No solo representa el edificio — lo comprende. Captura las relaciones entre sus componentes, sus procesos de gestión, su historial de decisiones y sus métricas de comportamiento en tiempo real. La clave está en la semántica: los datos tienen significado en contexto, no solo valores en una base de datos."
          },
          {
            "type": "quote",
            "text": "Un modelo BIM te dice qué hay en el edificio. Un gemelo digital semántico te dice cómo funciona, por qué se tomó cada decisión sobre él y qué ocurrirá si cambias algo.",
            "attribution": ""
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Las cuatro capas de un gemelo digital semántico"
          },
          {
            "type": "paragraph",
            "text": "Para que un gemelo digital sea realmente semántico — capaz de soportar decisiones operativas reales — necesita integrar cuatro capas de información:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Capa física: el modelo del activo con sus componentes, materiales y sistemas. El punto de partida, no el destino.",
              "Capa de datos en tiempo real: sensores, medidores, sistemas de gestión del edificio que actualizan el estado del gemelo de forma continua.",
              "Capa semántica: las relaciones entre componentes, procesos y decisiones. El 'porqué' que convierte los datos en contexto.",
              "Capa de inteligencia: los modelos analíticos y agentes de IA que convierten el contexto en recomendaciones accionables."
            ]
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Por qué el BIM solo no es suficiente"
          },
          {
            "type": "paragraph",
            "text": "BIM ha sido el estándar de facto en la industria durante más de una década. Ha mejorado enormemente la colaboración en diseño y ha reducido errores en obra. Pero tiene limitaciones estructurales que lo hacen insuficiente como base para la gestión operativa del ciclo de vida:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Los modelos BIM son estáticos: no se actualizan automáticamente con el estado real del edificio durante su operación.",
              "La interoperabilidad es limitada: los formatos IFC son un paso adelante, pero la mayoría de datos operativos del edificio viven fuera del modelo BIM.",
              "La semántica es débil: BIM captura geometría y atributos, pero no las relaciones causales entre decisiones y consecuencias."
            ]
          },
          {
            "type": "paragraph",
            "text": "El gemelo digital semántico no reemplaza el BIM — lo trasciende. Usa el modelo BIM como capa base y lo enriquece con todas las dimensiones que el BIM por sí solo no puede capturar."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Aplicaciones reales en el ciclo de vida"
          },
          {
            "type": "paragraph",
            "text": "Las aplicaciones del gemelo digital semántico se extienden por todo el ciclo de vida del activo:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Diseño: comparación de alternativas con impacto en coste, huella y energía calculado antes de la decisión.",
              "Construcción: seguimiento en tiempo real del avance versus planificación, con alertas tempranas de desviaciones.",
              "Operación: mantenimiento predictivo basado en datos de comportamiento real, optimización del consumo energético.",
              "Transacciones: due diligence basada en datos verificables del historial del activo, no en documentación estática.",
              "Ciclo de vida final: planificación de renovación, reconversión o demolición con datos de estado real del activo."
            ]
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El gemelo digital semántico en AB360"
          },
          {
            "type": "paragraph",
            "text": "El núcleo de AB360 es un gemelo digital semántico del edificio. No es una capa de visualización — es la infraestructura de datos sobre la que operan los tres agentes de IA de la plataforma."
          },
          {
            "type": "paragraph",
            "text": "SimuLab usa el gemelo para simular el impacto de decisiones de diseño en coste y sostenibilidad. Cycle Planner lo usa para convertir esas decisiones en planificación. Platón lo usa para asistir la toma de decisiones conectando datos, normativa y conocimiento del proyecto en tiempo real."
          },
          {
            "type": "callout",
            "text": "Dentro de cinco años, la pregunta no será '¿tiene su activo un gemelo digital?' sino '¿qué tan inteligente es su gemelo?'. Las organizaciones que construyan esa infraestructura hoy estarán jugando un partido diferente al del resto."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Cómo evaluar si su activo está listo"
          },
          {
            "type": "paragraph",
            "text": "El primer paso para avanzar hacia un gemelo digital semántico no es tecnológico — es diagnóstico. Las preguntas que importan son: ¿Qué datos del activo están siendo capturados hoy? ¿Dónde están almacenados y en qué formatos? ¿Quién tiene acceso a ellos y cuándo? ¿Qué decisiones podrían tomarse mejor si esos datos estuvieran conectados?"
          },
          {
            "type": "paragraph",
            "text": "A partir de ese diagnóstico, el camino hacia un gemelo digital semántico se convierte en una hoja de ruta concreta, no en una apuesta tecnológica ciega."
          }
        ]
      },
      "en": {
        "title": "Does your asset have a Semantic Digital Twin? The standard that is coming",
        "kicker": "",
        "excerpt": "The digital twin is no longer a technological promise — it is a real operational infrastructure. But there is a critical difference between a digital 3D model and a semantic digital twin. That difference determines its real value.",
        "seo_title": "Semantic Digital Twin in construction | AB360 Blog",
        "seo_description": "Discover what a semantic digital twin is, why it goes beyond BIM and 3D modelling, and how it is transforming asset management in the construction sector.",
        "cover_alt": "Modelo 3D de edificio con capas de datos superpuestas",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "The term 'digital twin' has been circulating in the construction sector for years. The problem is that the ambiguity of the term hides a critical difference that determines the real value of the technology."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "The difference between a digital model and a semantic twin"
          },
          {
            "type": "paragraph",
            "text": "A digital building model captures geometry and static attributes. A semantic digital twin fundamentally differs — it does not just represent the building, it understands it. It captures relationships between components, management processes, decision history, and real-time performance metrics."
          },
          {
            "type": "quote",
            "text": "A BIM model tells you what is in the building. A semantic digital twin tells you how it works, why every decision about it was made, and what will happen if you change something.",
            "attribution": ""
          },
          {
            "type": "callout",
            "text": "Within five years, the question will not be 'does your asset have a digital twin?' but 'how intelligent is your twin?'. Organisations that build that infrastructure today will be playing a different game from the rest."
          }
        ]
      },
      "ca": {
        "title": "Disposa el seu actiu d'un Bessó Digital Semàntic? L'estàndard que ve",
        "kicker": "",
        "excerpt": "El bessó digital ja no és una promesa tecnològica — és una infraestructura operativa real. Però hi ha una diferència crítica entre un model 3D digital i un bessó digital semàntic. Aquesta diferència és la que determina el seu valor real.",
        "seo_title": "Bessó Digital Semàntic en edificació | AB360 Blog",
        "seo_description": "Descobreix què és el bessó digital semàntic, per què va més enllà del BIM i el modelat 3D, i com està transformant la gestió d'actius al sector de l'edificació.",
        "cover_alt": "Modelo 3D de edificio con capas de datos superpuestas",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "El terme 'bessó digital' fa anys que circula al sector de l'edificació. El problema és que l'ambigüitat del terme amaga una diferència crítica que determina el valor real de la tecnologia."
          },
          {
            "type": "callout",
            "text": "D'aquí a cinc anys, la pregunta no serà 'té el seu actiu un bessó digital?' sinó 'com d'intel·ligent és el seu bessó?'."
          }
        ]
      }
    }
  },
  {
    "slug": "la-era-del-dato",
    "type": "article",
    "status": "published",
    "published_at": "2025-11-10",
    "reading_time_min": 7,
    "categories": [
      "datos",
      "estrategia"
    ],
    "featured": false,
    "sort_order": 0,
    "cover_src": "/images/articles/la-era-del-dato.jpg",
    "pdf_src": "",
    "author_name": "Eduardo Núñez",
    "author_role": "COO de yutopias systems",
    "author_photo": "",
    "author_linkedin": "",
    "translations": {
      "es": {
        "title": "La era del dato en edificación: de la intuición a la inteligencia operativa",
        "kicker": "",
        "excerpt": "El sector de la edificación lleva décadas tomando decisiones basadas en experiencia e intuición. La transición hacia decisiones basadas en datos no es una opción — es una condición de supervivencia competitiva.",
        "seo_title": "La era del dato en edificación | AB360 Blog",
        "seo_description": "Cómo la transición de la intuición a la inteligencia operativa basada en datos transforma la edificación. El rol de los datos en la toma de decisiones de construcción y gestión de activos.",
        "cover_alt": "Visualización de flujos de datos en pantalla oscura",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "Hay un consenso implícito en el sector de la edificación que durante décadas ha funcionado como un axioma: la experiencia basta. Un buen promotor sabe qué funciona. Un arquitecto experimentado conoce los materiales. Un director de obra con veinte años en el sector no necesita un modelo para estimar riesgos."
          },
          {
            "type": "paragraph",
            "text": "Ese axioma ya no es verdadero. No porque la experiencia haya perdido valor — sigue siendo fundamental. Sino porque el entorno en el que se toman decisiones ha cambiado radicalmente en complejidad, velocidad y consecuencias."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Por qué la intuición ya no es suficiente"
          },
          {
            "type": "paragraph",
            "text": "Tres fuerzas están presionando simultáneamente sobre el sector y cambiando las reglas del juego:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Regulación creciente: la taxonomía europea, la EPBD y los requisitos de reporting ESG exigen datos verificables, no estimaciones. Lo que antes era opcional hoy es obligatorio.",
              "Márgenes en compresión: la volatilidad en precios de materiales y energía hace que la capacidad de simular escenarios antes de comprometerse sea una ventaja competitiva directa.",
              "Complejidad sistémica: un edificio moderno involucra más actores, más normativas y más interdependencias que cualquier proyecto de hace veinte años. La experiencia de uno no cubre la complejidad del sistema."
            ]
          },
          {
            "type": "quote",
            "text": "No es que la experiencia sea mala. Es que la experiencia sin datos se convierte en un riesgo gestionado a ciegas.",
            "attribution": ""
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Qué significa operar con inteligencia de datos"
          },
          {
            "type": "paragraph",
            "text": "La inteligencia operativa basada en datos no reemplaza el juicio humano — lo amplifica. Significa tener acceso a información relevante en el momento en que puede influir en una decisión. Significa poder comparar escenarios antes de ejecutar. Significa que cuando alguien propone una solución constructiva, puedes ver inmediatamente su impacto en coste, huella de carbono y consumo energético."
          },
          {
            "type": "paragraph",
            "text": "La diferencia entre operar con y sin datos no es de eficiencia marginal. Es estructural: el que opera con datos puede aprender y mejorar de forma sistemática. El que opera sin ellos repite los mismos errores con mejor packaging."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Los datos que importan en edificación"
          },
          {
            "type": "paragraph",
            "text": "No todos los datos tienen el mismo valor. En el contexto de la edificación, los datos que generan mayor ventaja competitiva son aquellos que conectan tres dimensiones que normalmente operan en silos:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Datos de coste: no solo el presupuesto estimado, sino el coste real por partida, por tipología, actualizado con la volatilidad de mercado.",
              "Datos de sostenibilidad: huellas de carbono, energética e hídrica por solución constructiva, calculadas con metodologías estandarizadas (ACV).",
              "Datos de ciclo de vida: mantenimiento, degradación, valor residual — los datos que determinan el coste total de propiedad del activo."
            ]
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El gemelo digital como infraestructura de datos"
          },
          {
            "type": "paragraph",
            "text": "El gemelo digital semántico no es una representación visual del edificio. Es la infraestructura que hace posible que los datos del activo sean accesibles, relacionados y útiles para la toma de decisiones en tiempo real. Cada decisión que se toma sobre el edificio — desde el diseño hasta la operación — queda registrada y conectada con sus consecuencias."
          },
          {
            "type": "paragraph",
            "text": "AB360 construye sobre este principio. El gemelo digital semántico es el núcleo. Los agentes de IA — SimuLab, Cycle Planner y Platón — son las interfaces que convierten esos datos en inteligencia operativa para cada actor del ciclo de vida."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Cómo empezar la transición"
          },
          {
            "type": "paragraph",
            "text": "La transición hacia operaciones basadas en datos no requiere un cambio radical de la noche a la mañana. Requiere empezar a capturar datos sistemáticamente donde antes no existían, y usar esos datos para tomar al menos una decisión diferente a la que habrías tomado sin ellos. Eso es todo. El aprendizaje acumulativo hace el resto."
          },
          {
            "type": "callout",
            "text": "Las organizaciones que empiecen antes a operar con datos no solo serán más eficientes. Serán las que tengan el mayor activo competitivo del sector en los próximos diez años: datos propios que nadie más tiene."
          }
        ]
      },
      "en": {
        "title": "The data era in construction: from intuition to operational intelligence",
        "kicker": "",
        "excerpt": "The construction sector has been making decisions based on experience and intuition for decades. The shift to data-driven decisions is not an option — it is a condition of competitive survival.",
        "seo_title": "The data era in construction | AB360 Blog",
        "seo_description": "How the shift from intuition to data-driven operational intelligence is transforming construction. The role of data in construction decision-making and asset management.",
        "cover_alt": "Visualización de flujos de datos en pantalla oscura",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "There is an implicit consensus in the construction sector that has functioned as an axiom for decades: experience is enough. That axiom is no longer true — not because experience has lost value, but because the environment in which decisions are made has changed radically in complexity, speed, and consequences."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Why intuition is no longer enough"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Growing regulation: the EU taxonomy, EPBD, and ESG reporting requirements demand verifiable data, not estimates.",
              "Compressed margins: volatility in materials and energy prices makes the ability to simulate scenarios before committing a direct competitive advantage.",
              "Systemic complexity: a modern building involves more stakeholders, more regulations, and more interdependencies than any project from twenty years ago."
            ]
          },
          {
            "type": "callout",
            "text": "Organisations that start operating with data earlier will not only be more efficient. They will have the greatest competitive asset in the sector over the next ten years: proprietary data that no one else has."
          }
        ]
      },
      "ca": {
        "title": "L'era de les dades en edificació: de la intuïció a la intel·ligència operativa",
        "kicker": "",
        "excerpt": "El sector de l'edificació porta dècades prenent decisions basades en experiència i intuïció. La transició cap a decisions basades en dades no és una opció — és una condició de supervivència competitiva.",
        "seo_title": "L'era de les dades en edificació | AB360 Blog",
        "seo_description": "Com la transició de la intuïció a la intel·ligència operativa basada en dades transforma l'edificació.",
        "cover_alt": "Visualización de flujos de datos en pantalla oscura",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "Hi ha un consens implícit al sector de l'edificació que durant dècades ha funcionat com un axioma: l'experiència n'hi ha prou. Aquest axioma ja no és veritat."
          },
          {
            "type": "callout",
            "text": "Les organitzacions que comencin abans a operar amb dades no només seran més eficients. Seran les que tinguin el major actiu competitiu del sector en els propers deu anys."
          }
        ]
      }
    }
  },
  {
    "slug": "roi-de-la-sostenibilidad",
    "type": "article",
    "status": "published",
    "published_at": "2025-10-15",
    "reading_time_min": 6,
    "categories": [
      "sostenibilidad",
      "estrategia"
    ],
    "featured": false,
    "sort_order": 0,
    "cover_src": "/images/articles/roi-de-la-sostenibilidad.jpg",
    "pdf_src": "",
    "author_name": "Eduardo Núñez",
    "author_role": "COO de yutopias systems",
    "author_photo": "",
    "author_linkedin": "",
    "translations": {
      "es": {
        "title": "El ROI de la sostenibilidad: cómo medir el impacto económico de las decisiones verdes",
        "kicker": "",
        "excerpt": "La sostenibilidad ya no es solo una obligación regulatoria. Es una fuente de ventaja competitiva medible. El desafío está en cuantificar su retorno antes de ejecutar, no después.",
        "seo_title": "El ROI de la sostenibilidad en edificación | AB360 Blog",
        "seo_description": "Aprende a medir el impacto económico real de las decisiones de sostenibilidad en edificación. Casos reales y metodología para calcular el ROI verde antes de ejecutar.",
        "cover_alt": "Gráfico de rentabilidad y métricas de sostenibilidad en pantalla",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "Durante años, la sostenibilidad en edificación fue tratada como un coste adicional que había que justificar. Hoy, esa narrativa está completamente invertida: quien no mide el impacto de sus decisiones sobre la huella de carbono, el consumo energético y el agua está asumiendo un riesgo financiero real."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El problema de medir el ROI sostenible"
          },
          {
            "type": "paragraph",
            "text": "El principal obstáculo para cuantificar el retorno de las decisiones verdes no es conceptual — es metodológico. Las organizaciones saben que instalar paneles solares o mejorar el aislamiento tiene un impacto positivo. Pero rara vez pueden responder con precisión a preguntas como: ¿en cuántos años se recupera la inversión? ¿Qué solución tiene mejor ratio coste/impacto en este edificio específico? ¿Cómo afecta esta decisión al valor del activo en el mercado?"
          },
          {
            "type": "quote",
            "text": "No es falta de datos. Es falta de un sistema que conecte esos datos con las decisiones en el momento correcto.",
            "attribution": ""
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Las tres dimensiones del ROI sostenible"
          },
          {
            "type": "paragraph",
            "text": "El retorno de una decisión sostenible en edificación opera en tres dimensiones simultáneas que deben medirse de forma integrada:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "ROI directo: ahorro en costes operativos (energía, agua, mantenimiento) que se materializa durante la vida útil del activo.",
              "ROI regulatorio: reducción de riesgo ante normativas de eficiencia energética, taxonomía europea y requisitos de financiación verde.",
              "ROI de valor de activo: impacto en el precio de venta o alquiler. Los edificios con certificaciones de eficiencia energética demuestran un premium de entre el 5% y el 15% en mercados maduros."
            ]
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El rol de la simulación en el cálculo del ROI"
          },
          {
            "type": "paragraph",
            "text": "La simulación transforma el cálculo del ROI sostenible de un ejercicio retrospectivo en una herramienta predictiva. En lugar de calcular el impacto después de construir, puedes comparar escenarios antes de tomar la decisión: ¿qué solución de fachada tiene mejor ratio de reducción de huella por euro invertido? ¿El aislamiento extra compensa en este clima específico?"
          },
          {
            "type": "paragraph",
            "text": "SimuLab, el primer agente de AB360, está diseñado exactamente para esto. Integra coste, huella de carbono, consumo energético e hídrico en un único modelo. No solo calcula — compara escenarios y cuantifica el impacto de cada decisión antes de ejecutarla."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El contexto regulatorio como acelerador"
          },
          {
            "type": "paragraph",
            "text": "La Directiva de Eficiencia Energética de los Edificios (EPBD) establece que todos los edificios nuevos de la UE deben ser de emisiones cero a partir de 2028. Los existentes tienen hoja de ruta hasta 2050. Esto no es solo una carga regulatoria — es una señal de mercado clara: los activos que no cumplan con estos estándares perderán valor de forma acelerada."
          },
          {
            "type": "callout",
            "text": "Los edificios que no puedan demostrar su rendimiento energético con datos verificables estarán en desventaja en el mercado de financiación verde, con costes de capital más altos y menor liquidez."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Cómo empezar a medir"
          },
          {
            "type": "paragraph",
            "text": "El primer paso para medir el ROI sostenible no es implementar una herramienta — es definir qué métricas importan para tu tipo de activo y tu estrategia de negocio. Las huellas de carbono, energética e hídrica son el punto de partida. Pero el marco debe incluir también el ciclo de vida completo del activo: desde la construcción hasta la demolición o reconversión."
          },
          {
            "type": "paragraph",
            "text": "Las organizaciones que consigan conectar estas métricas con sus decisiones de inversión — antes de ejecutar — tendrán una ventaja competitiva estructural en el mercado de la próxima década."
          }
        ]
      },
      "en": {
        "title": "The ROI of sustainability: how to measure the economic impact of green decisions",
        "kicker": "",
        "excerpt": "Sustainability is no longer just a regulatory obligation. It is a measurable source of competitive advantage. The challenge lies in quantifying its return before execution, not after.",
        "seo_title": "The ROI of sustainability in construction | AB360 Blog",
        "seo_description": "Learn to measure the real economic impact of sustainability decisions in construction. Real cases and methodology for calculating the green ROI before execution.",
        "cover_alt": "Gráfico de rentabilidad y métricas de sostenibilidad en pantalla",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "For years, sustainability in construction was treated as an additional cost that needed to be justified. Today, that narrative has completely reversed: those who do not measure the impact of their decisions on carbon footprint, energy consumption, and water use are taking on real financial risk."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "The three dimensions of sustainable ROI"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Direct ROI: savings in operating costs (energy, water, maintenance) that materialise over the asset's useful life.",
              "Regulatory ROI: risk reduction in light of energy efficiency regulations, EU taxonomy, and green financing requirements.",
              "Asset value ROI: impact on sale or rental price. Buildings with energy efficiency certifications show a premium of between 5% and 15% in mature markets."
            ]
          },
          {
            "type": "callout",
            "text": "Buildings that cannot demonstrate their energy performance with verifiable data will be at a disadvantage in the green financing market, with higher capital costs and lower liquidity."
          }
        ]
      },
      "ca": {
        "title": "El ROI de la sostenibilitat: com mesurar l'impacte econòmic de les decisions verdes",
        "kicker": "",
        "excerpt": "La sostenibilitat ja no és només una obligació regulatòria. És una font d'avantatge competitiu mesurable. El repte és quantificar el seu retorn abans d'executar, no després.",
        "seo_title": "El ROI de la sostenibilitat en edificació | AB360 Blog",
        "seo_description": "Aprèn a mesurar l'impacte econòmic real de les decisions de sostenibilitat en edificació. Casos reals i metodologia per calcular el ROI verd abans d'executar.",
        "cover_alt": "Gráfico de rentabilidad y métricas de sostenibilidad en pantalla",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "Durant anys, la sostenibilitat en edificació va ser tractada com un cost addicional que calia justificar. Avui, aquesta narrativa està completament invertida."
          },
          {
            "type": "callout",
            "text": "Els edificis que no puguin demostrar el seu rendiment energètic amb dades verificables estaran en desavantatge al mercat de finançament verd."
          }
        ]
      }
    }
  },
  {
    "slug": "adios-a-los-silos",
    "type": "article",
    "status": "published",
    "published_at": "2025-09-22",
    "reading_time_min": 5,
    "categories": [
      "datos",
      "tecnologia"
    ],
    "featured": true,
    "sort_order": 0,
    "cover_src": "/images/articles/adios-a-los-silos.jpg",
    "pdf_src": "",
    "author_name": "Eduardo Núñez",
    "author_role": "COO de yutopias systems",
    "author_photo": "",
    "author_linkedin": "",
    "translations": {
      "es": {
        "title": "Adiós a los silos: La integración de datos que revoluciona el ciclo de vida de los edificios",
        "kicker": "",
        "excerpt": "La fragmentación de información entre actores del sector de la edificación genera ineficiencias, sobrecostes y decisiones tardías. La integración de datos transforma radicalmente cómo se gestiona todo el ciclo de vida del edificio.",
        "seo_title": "Adiós a los silos de datos en edificación | AB360 Blog",
        "seo_description": "Descubre cómo la integración de datos elimina los silos de información en el sector de la edificación y mejora la toma de decisiones en todo el ciclo de vida del edificio.",
        "cover_alt": "Mujer revisando paneles de datos en oficina",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "El sector de la edificación sigue operando con una paradoja: nunca ha habido más datos disponibles y, sin embargo, las decisiones más críticas se toman con información incompleta, tardía o directamente equivocada."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El problema de los silos en edificación"
          },
          {
            "type": "paragraph",
            "text": "Cada actor del ciclo de vida de un edificio — promotores, arquitectos, constructoras, ingenieros, gestores de activos — trabaja con su propio ecosistema de datos. Los datos existen. El problema es que están atrapados en silos: sistemas incompatibles, formatos propietarios y procesos que no hablan entre sí."
          },
          {
            "type": "paragraph",
            "text": "El resultado es predecible: cuando la información finalmente llega, la decisión ya está tomada. O peor: se usa para justificarla, no para mejorarla."
          },
          {
            "type": "quote",
            "text": "Los datos existen. El problema es que están atrapados en silos: sistemas incompatibles, formatos propietarios y procesos que no hablan entre sí.",
            "attribution": ""
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Qué significa realmente integrar datos"
          },
          {
            "type": "paragraph",
            "text": "Integrar datos no es simplemente conectar sistemas. Es crear un lenguaje común que permita que la información fluya entre actores en el momento en que es útil, no después. Implica tres capas que deben funcionar juntas:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Interoperabilidad técnica: los sistemas deben poder comunicarse sin fricciones.",
              "Semántica compartida: los datos deben significar lo mismo para todos los actores.",
              "Temporalidad correcta: la información debe llegar cuando puede influir en la decisión, no cuando ya es irrelevante."
            ]
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El gemelo digital semántico como respuesta"
          },
          {
            "type": "paragraph",
            "text": "En el centro de AB360 hay un gemelo digital semántico del edificio. No es una representación visual del activo — es una comprensión operativa. Integra los datos del objeto y los procesos de gestión de su ciclo de vida. Relaciona su significado. Desde la promoción hasta la explotación."
          },
          {
            "type": "paragraph",
            "text": "Sobre ese núcleo operan tres agentes de IA especializados — SimuLab, Cycle Planner y Platón — cada uno diseñado para eliminar fricciones en una fase del ciclo de vida. El resultado no es solo eficiencia: es la capacidad de simular decisiones antes de ejecutarlas."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El impacto real de romper los silos"
          },
          {
            "type": "paragraph",
            "text": "Los beneficios de la integración de datos van mucho más allá de la eficiencia operativa. Cuando los datos fluyen correctamente entre actores:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Las decisiones de diseño tienen en cuenta el impacto en coste, huella de carbono y consumo energético desde el primer momento.",
              "Los equipos de ejecución trabajan con información actualizada en tiempo real, no con versiones desincronizadas.",
              "Los gestores de activos pueden planificar el mantenimiento preventivo con datos reales de comportamiento del edificio.",
              "Los inversores pueden evaluar el riesgo climático y regulatorio sobre datos concretos, no estimaciones."
            ]
          },
          {
            "type": "callout",
            "text": "La integración de datos no es un problema tecnológico. Es un problema de coordinación entre actores que operan con incentivos distintos. La tecnología es el habilitador — la voluntad de compartir datos, la clave."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El camino hacia adelante"
          },
          {
            "type": "paragraph",
            "text": "La integración de datos en edificación no ocurrirá de forma espontánea. Requiere estándares comunes, incentivos regulatorios y herramientas que hagan que compartir datos sea más valioso que mantenerlos en silos. La taxonomía europea de sostenibilidad y las nuevas directivas de eficiencia energética están empujando en esa dirección."
          },
          {
            "type": "paragraph",
            "text": "Las organizaciones que entiendan esto primero — y actúen en consecuencia — no solo serán más eficientes. Serán las que definan el estándar del sector en la próxima década."
          }
        ]
      },
      "en": {
        "title": "Goodbye to silos: The data integration that is revolutionising the building lifecycle",
        "kicker": "",
        "excerpt": "Information fragmentation among construction sector stakeholders generates inefficiencies, cost overruns, and late decisions. Data integration radically transforms how the entire building lifecycle is managed.",
        "seo_title": "Goodbye to data silos in construction | AB360 Blog",
        "seo_description": "Discover how data integration eliminates information silos in the construction sector and improves decision-making throughout the building lifecycle.",
        "cover_alt": "Mujer revisando paneles de datos en oficina",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "The construction sector continues to operate with a paradox: there has never been more data available, yet the most critical decisions are made with incomplete, late, or simply wrong information."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "The silo problem in construction"
          },
          {
            "type": "paragraph",
            "text": "Every stakeholder in the building lifecycle — developers, architects, contractors, engineers, asset managers — works within their own data ecosystem. The data exists. The problem is that it is trapped in silos: incompatible systems, proprietary formats, and processes that do not communicate with each other."
          },
          {
            "type": "paragraph",
            "text": "The result is predictable: by the time the information arrives, the decision has already been made. Or worse — it is used to justify the decision, not to improve it."
          },
          {
            "type": "quote",
            "text": "The data exists. The problem is that it is trapped in silos: incompatible systems, proprietary formats, and processes that do not communicate with each other.",
            "attribution": ""
          },
          {
            "type": "heading",
            "level": 2,
            "text": "What data integration really means"
          },
          {
            "type": "paragraph",
            "text": "Integrating data is not simply connecting systems. It means creating a common language that allows information to flow between stakeholders when it is useful, not after the fact. It involves three layers that must work together:"
          },
          {
            "type": "list",
            "style": "bullet",
            "items": [
              "Technical interoperability: systems must be able to communicate without friction.",
              "Shared semantics: data must mean the same thing to all stakeholders.",
              "Correct timing: information must arrive when it can influence a decision, not when it is already irrelevant."
            ]
          },
          {
            "type": "heading",
            "level": 2,
            "text": "The semantic digital twin as the answer"
          },
          {
            "type": "paragraph",
            "text": "At the core of AB360 is a semantic digital twin of the building. It is not a visual representation of the asset — it is an operational understanding. It integrates the object's data and the management processes of its lifecycle. It connects their meaning. From development to operation."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "The real impact of breaking silos"
          },
          {
            "type": "paragraph",
            "text": "The benefits of data integration go far beyond operational efficiency. When data flows correctly between stakeholders, design decisions can account for cost, carbon footprint, and energy consumption from the very start."
          },
          {
            "type": "callout",
            "text": "Data integration is not a technology problem. It is a coordination problem between actors operating with different incentives. Technology is the enabler — the willingness to share data is the key."
          }
        ]
      },
      "ca": {
        "title": "Adéu als sitges: La integració de dades que revoluciona el cicle de vida dels edificis",
        "kicker": "",
        "excerpt": "La fragmentació d'informació entre actors del sector de l'edificació genera ineficiències, sobrecostos i decisions tardanes. La integració de dades transforma radicalment com es gestiona tot el cicle de vida de l'edifici.",
        "seo_title": "Adéu als sitges de dades en edificació | AB360 Blog",
        "seo_description": "Descobreix com la integració de dades elimina els sitges d'informació al sector de l'edificació i millora la presa de decisions en tot el cicle de vida de l'edifici.",
        "cover_alt": "Mujer revisando paneles de datos en oficina",
        "cover_caption": "",
        "blocks": [
          {
            "type": "paragraph",
            "text": "El sector de l'edificació continua operant amb una paradoxa: mai no hi ha hagut més dades disponibles i, tanmateix, les decisions més crítiques es prenen amb informació incompleta, tardana o directament errònia."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "El problema dels sitges en edificació"
          },
          {
            "type": "paragraph",
            "text": "Cada actor del cicle de vida d'un edifici — promotors, arquitectes, constructores, enginyers, gestors d'actius — treballa amb el seu propi ecosistema de dades. Les dades existeixen. El problema és que estan atrapades en sitges: sistemes incompatibles, formats propietaris i processos que no es comuniquen entre si."
          },
          {
            "type": "callout",
            "text": "La integració de dades no és un problema tecnològic. És un problema de coordinació entre actors que operen amb incentius diferents."
          }
        ]
      }
    }
  },
  {
    "slug": "nadie-transforma-el-sector-solo",
    "type": "article",
    "status": "draft",
    "published_at": "2026-11-30",
    "reading_time_min": 4,
    "categories": [
      "estrategia"
    ],
    "featured": false,
    "sort_order": 0,
    "cover_src": "/images/articles/baro-de-viver.jpg",
    "pdf_src": "",
    "author_name": "Juanjo Moreno",
    "author_role": "CEO",
    "author_photo": "/images/programa/bootcamp-zero/ponente-juanjo-moreno.jpg",
    "author_linkedin": "https://www.linkedin.com/in/juanjo-moreno/",
    "translations": {
      "es": {
        "title": "Nadie transforma el sector solo",
        "kicker": "Cómo llegamos hasta aquí",
        "excerpt": "Lo que empezó en una obra de Baró de Viver es hoy un programa con la APCE para que promotoras y constructoras innoven juntas: adaptar antes de adoptar.",
        "seo_title": "",
        "seo_description": "",
        "cover_alt": "Centro Cívico y Espacio de Gent Gran Baró de Viver, en Barcelona",
        "cover_caption": "Centro Cívico y Espacio de Gent Gran Baró de Viver. Imagen: Territori 24 · Foto: Adrià Goula.",
        "blocks": [
          {
            "type": "lead",
            "text": "En 2012, el Ayuntamiento de Barcelona y BIMSA convocaron un concurso para un nuevo centro cívico en Baró de Viver, un barrio de 2.500 vecinos junto al Besòs. Se presentaron 117 equipos. Ganó Territori 24. El proyecto apostaba por la sostenibilidad, pero nadie iba a pagar por certificarla."
          },
          {
            "type": "paragraph",
            "text": "El arquitecto era Iván Pérez Bares, hoy cofundador de Yūtopias Systems y nuestro director de innovación (CiNO). Yo llevaba el equipamiento. Nos conocimos allí, entre planos y presupuestos ajustados."
          },
          {
            "type": "paragraph",
            "text": "Y Territori 24 tomó una decisión que nadie le había pedido: asumir la certificación LEED con sus propios costes de proyecto."
          },
          {
            "type": "paragraph",
            "text": "El resultado fue el Centro Cívico y Espacio de Gent Gran Baró de Viver, que abrió sus puertas en 2015. El Ayuntamiento de Barcelona lo presenta como el primer equipamiento sociocultural de España con certificación LEED Platinum, el nivel más alto del sistema de certificación del U.S. Green Building Council."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Lo que dicen los números"
          },
          {
            "type": "card",
            "badgeTitle": "LEED",
            "badgeSubtitle": "Platinum",
            "badgeNote": "Obra nueva",
            "eyebrow": "Resultados certificados",
            "text": "El edificio tiene la certificación LEED Platinum, que concede de forma independiente el U.S. Green Building Council, y la calificación energética A.",
            "footnote": "Fuentes: Ayuntamiento de Barcelona, Arquitectura Catalana y Territori 24. Referencias al final."
          },
          {
            "type": "stats",
            "items": [
              {
                "value": "-48 %",
                "label": "de energía que un edificio estándar"
              },
              {
                "value": "-34 %",
                "label": "de coste frente a un equipamiento habitual"
              },
              {
                "value": "-41 %",
                "label": "de emisiones en todo su ciclo de vida"
              }
            ]
          },
          {
            "type": "paragraph",
            "text": "El concurso permitía gastar hasta 2,7 millones de euros. El edificio costó unos 2,2 millones, IVA incluido. Tiene certificación energética A y produce con sus placas solares el 16 % de la energía que gasta. Las cifras son de los datos del proyecto."
          },
          {
            "type": "paragraph",
            "text": "Nada de eso salió de una tecnología espectacular. Salió de un método. Durante todo el proyecto, Territori 24 modelizó la energía del edificio y ajustó cada decisión mirando a la vez el coste, el consumo y las emisiones. Lo que ahorraba en un sitio lo reinvertía en renovables, agua de lluvia y cubierta vegetal."
          },
          {
            "type": "paragraph",
            "text": "Era una simulación permanente, antes de que existieran herramientas para hacerla fácil. La primera versión de lo que hoy hace simulab."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Nadie tenía todas las piezas"
          },
          {
            "type": "paragraph",
            "text": "El arquitecto sabía de energía y de envolvente. Quien equipaba sabía de uso y de costes. Quien fabricaba y montaba sabía de plazos. Ninguno, solo, habría llegado a ese resultado."
          },
          {
            "type": "paragraph",
            "text": "Esa idea nos acompaña desde entonces. En la edificación, la mejor decisión casi nunca está en una sola mesa. Está repartida entre promotor, proyectista y constructor."
          },
          {
            "type": "statement",
            "text": "Y cuanto antes se sientan juntos,",
            "accent": "mejor se ajustan coste, plazo, energía y carbono."
          },
          {
            "type": "paragraph",
            "text": "El problema es que el sector no trabaja así. Cada uno decide en su fase, con su información y con su riesgo."
          },
          {
            "type": "paragraph",
            "text": "El proyectista no ve el coste real de obra. El constructor llega cuando el diseño ya está cerrado. El promotor decide la viabilidad con las cifras de su última promoción."
          },
          {
            "type": "paragraph",
            "text": "No es mala fe. Es cómo está montado el proceso."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "De una obra a un método"
          },
          {
            "type": "paragraph",
            "text": "Seis años después, en 2020, Iván, Edu Núñez y yo fundamos Yūtopias. Queríamos convertir aquella intuición en una forma de trabajar."
          },
          {
            "type": "paragraph",
            "text": "No empezamos escribiendo código. Empezamos probándolo con empresas reales. En 2022 entrevistamos a promotoras, arquitectos, constructoras e ingenierías, de Urban Input a CBRE, Construcía o Serom. Y reunimos a varias en un taller de trabajo en el centro tecnológico Leitat, con el apoyo de la asociación 22@Network BCN y de ACCIÓ."
          },
          {
            "type": "paragraph",
            "text": "Un año antes, en 2021, esa misma asociación ya nos había concedido el distintivo IP22@ a la innovación con impacto en el distrito 22@. Lo recibió nuestro primer proyecto colectivo: un grupo de trabajo para crear oficinas más humanas y sostenibles."
          },
          {
            "type": "paragraph",
            "text": "Después vinieron los pilotos de innovación abierta, probando nuestras herramientas en proyectos reales, con el grupo constructor Sorigué y el estudio de arquitectura Pich-Aguilera. Y dos proyectos de I+D con La Salle-URL como socio de investigación."
          },
          {
            "type": "paragraph",
            "text": "Lo que aprendimos fue siempre lo mismo. La tecnología ayuda, pero lo que cambia los resultados es otra cosa: poner a decidir juntos a quienes antes decidían por separado. Con datos compartidos y antes de comprometer el dinero."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Hoy: un grupo de trabajo con la APCE"
          },
          {
            "type": "paragraph",
            "text": "Por eso el siguiente paso no es un producto más. Es un programa colaborativo con la APCE."
          },
          {
            "type": "paragraph",
            "text": "Varias promotoras y constructoras arraigadas en su territorio trabajan juntas. Identifican sus retos, los acotan y prueban soluciones en promociones reales. Y comparten lo que aprenden."
          },
          {
            "type": "paragraph",
            "text": "Es la misma lógica que impulsa la Unión Europea con su red de centros de innovación digital. En Cataluña la coordina ACCIÓ a través de DIH4CAT, y su principio es sencillo: probar antes de invertir. Nosotros lo llevamos un paso más allá: adaptar antes de adoptar."
          },
          {
            "type": "paragraph",
            "text": "No se trata de que todos usen la misma herramienta. Se trata de que nadie tenga que aprender solo."
          },
          {
            "type": "paragraph",
            "text": "Baró de Viver nos enseñó que se puede construir mejor sin gastar más. Con una condición: sentar en la misma mesa a quienes tienen las piezas."
          },
          {
            "type": "heading",
            "level": 2,
            "text": "Nadie transforma el sector solo. Tampoco nosotros."
          },
          {
            "type": "steps",
            "title": "Lo que puedes hacer esta semana",
            "items": [
              "Mira tu próxima promoción y apunta quién decide sin ver los datos del otro: el proyectista sin el coste de obra, el constructor sin el diseño.",
              "Antes de cerrar el estudio de viabilidad, reúne una hora a tu proyectista y a un constructor de confianza. Solo para revisar las tres partidas que más pesan.",
              "Recupera tu última promoción y anota tres decisiones que habrían cambiado con información de otra fase."
            ]
          },
          {
            "type": "faq",
            "title": "Preguntas frecuentes",
            "items": [
              {
                "q": "¿Construir sostenible cuesta más?",
                "a": "No necesariamente. Baró de Viver costó un 34 % menos que un equipamiento habitual de la ciudad. Es un solo edificio, no una regla, pero demuestra que la clave está en decidir pronto."
              },
              {
                "q": "¿Qué es la certificación LEED Platinum?",
                "a": "Es el nivel más alto de LEED, un sistema internacional que evalúa la sostenibilidad de un edificio: energía, agua, materiales y calidad del aire interior."
              },
              {
                "q": "¿Qué es el programa colaborativo con la APCE?",
                "a": "Un grupo de trabajo de promotoras y constructoras asociadas que definen sus retos y prueban soluciones en promociones reales, con el acompañamiento de Yūtopias."
              },
              {
                "q": "¿Hace falta tecnología para empezar?",
                "a": "No. Hace falta sentar a la misma mesa a quien proyecta, a quien construye y a quien invierte. La tecnología ayuda a que esa mesa decida con datos."
              }
            ]
          },
          {
            "type": "references",
            "title": "Referencias",
            "items": [
              {
                "label": "Ayuntamiento de Barcelona, Centre Cívic Baró de Viver",
                "url": "https://ajuntament.barcelona.cat/centrescivics/es/centre-civic/centre-civic-baro-de-viver",
                "note": "primer equipamiento sociocultural de España con LEED Platinum."
              },
              {
                "label": "Arquitectura Catalana",
                "url": "https://www.arquitecturacatalana.cat/es/obras/centre-civic-baro-de-viver",
                "note": "equipo, memoria y datos energéticos."
              },
              {
                "label": "Territori 24",
                "url": "https://territori24.com/es/portfolio-items/baro-de-viver/",
                "note": "coste, consumo y emisiones."
              },
              {
                "label": "Construible, 2012",
                "url": "https://www.construible.es/2012/08/20/hort-urbano",
                "note": "el concurso del Ayuntamiento y BIMSA."
              },
              {
                "label": "betévé, 2015",
                "url": "https://beteve.cat/general/centre-civic-baro-viver-leed-energia/",
                "note": "la apertura."
              }
            ]
          },
          {
            "type": "author",
            "bio": "Cofundador y CEO de Yūtopias. Lleva más de treinta años en el equipamiento de la edificación y es mediador especializado en adopción tecnológica."
          },
          {
            "type": "cta",
            "title": "¿Tu próxima promoción cumple tus criterios de inversión?",
            "text": "Lo vemos juntos en un diagnóstico de adaptación de 30 minutos, con tus números.",
            "buttonLabel": "Solicita un diagnóstico",
            "buttonUrl": "/es/contact/"
          }
        ]
      },
      "en": {
        "title": "",
        "kicker": "",
        "excerpt": "",
        "seo_title": "",
        "seo_description": "",
        "cover_alt": "",
        "cover_caption": "",
        "blocks": []
      },
      "ca": {
        "title": "",
        "kicker": "",
        "excerpt": "",
        "seo_title": "",
        "seo_description": "",
        "cover_alt": "",
        "cover_caption": "",
        "blocks": []
      }
    }
  }
]
JSON, true, 512, JSON_THROW_ON_ERROR);
