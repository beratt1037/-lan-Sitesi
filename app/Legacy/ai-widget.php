<div class="ai-helper" id="aiHelper">
    <button type="button" class="ai-helper-toggle" id="aiHelperToggle">
        <strong>beroAI</strong> ile ilan ara
    </button>
    <section class="ai-helper-panel" id="aiHelperPanel" aria-label="beroAI yardım paneli">
        <div class="ai-helper-head">
            <strong>beroAI</strong>
            <button type="button" id="aiHelperClose" aria-label="Kapat">×</button>
        </div>
        <p>Ne aradığını yaz, uygun ilan aramasına birlikte gidelim.</p>
        <div class="ai-helper-log" id="aiHelperLog">
            <div class="ai-message ai-message-bot">Merhaba, ilan bulma, hesap işlemleri ve güvenli alışveriş konularında yardım edebilirim.</div>
        </div>
        <textarea id="aiHelperInput" rows="3" placeholder="Örnek: 1+1 kiralık daire, otomatik araba"></textarea>
        <div class="ai-helper-chips">
            <button type="button" data-prompt="Kiralık 1+1 daire">Kiralık 1+1 daire</button>
            <button type="button" data-prompt="Otomatik aile arabası">Otomatik aile arabası</button>
            <button type="button" data-prompt="Yenilenmiş iPhone 14">Yenilenmiş iPhone 14</button>
        </div>
        <div class="ai-helper-actions">
            <button type="button" id="aiHelperAsk">Sor</button>
            <button type="button" id="aiHelperSearch">İlanları Bul</button>
        </div>
    </section>
</div>

<script>
(function () {
    var root = document.getElementById("aiHelper");
    if (!root || root.dataset.ready === "1") return;
    root.dataset.ready = "1";

    var panel = document.getElementById("aiHelperPanel");
    var toggle = document.getElementById("aiHelperToggle");
    var close = document.getElementById("aiHelperClose");
    var input = document.getElementById("aiHelperInput");
    var log = document.getElementById("aiHelperLog");
    var ask = document.getElementById("aiHelperAsk");
    var search = document.getElementById("aiHelperSearch");

    function openPanel() {
        root.classList.add("is-open");
        setTimeout(function () { input && input.focus(); }, 80);
    }

    function closePanel() {
        root.classList.remove("is-open");
    }

    function addMessage(text, type) {
        var item = document.createElement("div");
        item.className = "ai-message ai-message-" + type;
        item.textContent = text;
        log.appendChild(item);
        log.scrollTop = log.scrollHeight;
        return item;
    }

    function currentMessage() {
        return (input.value || "").trim();
    }

    toggle.addEventListener("click", function () {
        root.classList.toggle("is-open");
    });
    close.addEventListener("click", closePanel);

    root.querySelectorAll("[data-prompt]").forEach(function (button) {
        button.addEventListener("click", function () {
            input.value = button.dataset.prompt;
            openPanel();
        });
    });

    search.addEventListener("click", function () {
        var message = currentMessage();
        if (!message) {
            openPanel();
            return;
        }
        window.location.href = "/?search=" + encodeURIComponent(message);
    });

    ask.addEventListener("click", function () {
        var message = currentMessage();
        if (!message) return;
        addMessage(message, "user");
        input.value = "";
        var pending = addMessage("Cevap hazırlanıyor...", "bot");

        fetch("bot_api", {
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({message: message})
        })
        .then(function (response) { return response.json(); })
        .then(function (data) {
            pending.textContent = data.reply || "Şu an cevap veremiyorum. Arama yapmak istersen yazdığın kelimeyle ilanları bulabilirim.";
        })
        .catch(function () {
            pending.textContent = "Bağlantı kurulamadı. İstersen arama kutusuna yazıp İlanları Bul butonunu kullan.";
        });
    });

    input.addEventListener("keydown", function (event) {
        if (event.key === "Enter" && !event.shiftKey) {
            event.preventDefault();
            ask.click();
        }
    });
})();
</script>
