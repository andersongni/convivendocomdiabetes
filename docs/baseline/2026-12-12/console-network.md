# Console e rede

| Página | HTTP nav | Erros console | Warnings | Req falhas | Exemplo erro |
| --- | --- | --- | --- | --- | --- |
| / | 200 | 0 | 0 | 0 | — |
| /sobre/ | 200 | 23 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /clipping/ | 200 | 23 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /servicos/ | 200 | 23 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /blog/ | 200 | 23 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /blog/page/2/ | 200 | 23 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /hipoglicemia/ | 200 | 23 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /diabetes/ | 200 | 23 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /contato/ | 200 | 24 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /?s=glicemia | 200 | 23 | 1 | 0 | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/ |
| /pagina-inexistente-baseline-ccd-404/ | 404 | 24 | 1 | 1 | Failed to load resource: the server responded with a status of 404 (Not Found) |

## Popup newsletter (sem submit)

| Página | Visível | Controle fechar | Fechou | Reabriu na sessão |
| --- | --- | --- | --- | --- |
| / | false | — |  |  |
| /sobre/ | false | — |  |  |
| /clipping/ | false | — |  |  |
| /servicos/ | false | — |  |  |
| /blog/ | false | — |  |  |
| /blog/page/2/ | false | — |  |  |
| /hipoglicemia/ | true | {"tag":"A","text":"Brasileiros mais próximos do pâncreas ar","aria":null} | false | true |
| /diabetes/ | false | — |  |  |
| /contato/ | true | — |  |  |
| /?s=glicemia | false | — |  |  |
| /pagina-inexistente-baseline-ccd-404/ | false | — |  |  |
