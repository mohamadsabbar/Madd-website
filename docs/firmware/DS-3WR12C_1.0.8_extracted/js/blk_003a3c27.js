
            function setRem() {
                var metalEl = document.querySelector('meta[name=\'viewport\']')
                var dpr = window.devicePixelRatio || 1
                var scale = /(Android)/i.test(navigator.userAgent) ? 1 : 1 / dpr
                metalEl.setAttribute('content', 'width=device-width,viewport-fit=cover,initial-scale=' + scale + ',maximum-scale=' + scale + ',minimum-scale=' + scale + ',user-scalable=no')
                // 320 