/* 
  AI Chat Widget - Phase 4 
  Lightweight, secure, and API-ready.
*/

document.addEventListener('DOMContentLoaded', function() {
    const chatContainer = document.createElement('div');
    chatContainer.id = 'ai-chat-widget';
    chatContainer.innerHTML = `
        <div id="chat-circle" class="btn btn-primary shadow-lg">
            <i class="fas fa-comment-medical"></i>
        </div>
        
        <div class="chat-box shadow-lg" style="display: none;">
            <div class="chat-box-header">
                <span class="fw-bold">Dr. Shahila's Assistant</span>
                <span id="chat-box-toggle"><i class="fas fa-times"></i></span>
            </div>
            <div class="chat-box-body">
                <div class="chat-logs" id="chat-logs">
                    <div class="chat-msg bot">Hi! I'm Dr. Shahila's AI assistant. How can I help you today?</div>
                </div>
            </div>
            <div class="chat-input-row">
                <input type="text" id="chat-input" placeholder="Ask about pregnancy, PCOS, etc...">
                <button id="chat-submit"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>

        <style>
            #ai-chat-widget { position: fixed; bottom: 30px; right: 30px; z-index: 1000; font-family: 'Inter', sans-serif; }
            #chat-circle { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; cursor: pointer; transition: transform 0.3s; }
            #chat-circle:hover { transform: scale(1.1); }
            .chat-box { width: 320px; height: 450px; background: #fff; border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; position: absolute; bottom: 80px; right: 0; }
            .chat-box-header { background: #1080a2; color: #fff; padding: 15px; display: flex; justify-content: space-between; align-items: center; }
            #chat-box-toggle { cursor: pointer; }
            .chat-box-body { flex: 1; padding: 15px; overflow-y: auto; background: #f7fafc; }
            .chat-msg { margin-bottom: 10px; padding: 10px 15px; border-radius: 15px; font-size: 14px; max-width: 85%; line-height: 1.4; }
            .chat-msg.bot { background: #edf2f7; color: #2d3748; align-self: flex-start; }
            .chat-msg.user { background: #1080a2; color: #fff; align-self: flex-end; margin-left: auto; }
            .chat-input-row { padding: 10px; border-top: 1px solid #edf2f7; display: flex; gap: 5px; }
            #chat-input { flex: 1; border: 1px solid #edf2f7; border-radius: 20px; padding: 8px 15px; font-size: 14px; outline: none; }
            #chat-submit { background: #1080a2; color: #fff; border: none; border-radius: 50%; width: 35px; height: 35px; cursor: pointer; }
            .chat-logs { display: flex; flex-direction: column; }
        </style>
    `;
    document.body.appendChild(chatContainer);

    const circle = document.getElementById('chat-circle');
    const box = document.querySelector('.chat-box');
    const toggle = document.getElementById('chat-box-toggle');
    const input = document.getElementById('chat-input');
    const submit = document.getElementById('chat-submit');
    const logs = document.getElementById('chat-logs');

    circle.addEventListener('click', () => {
        circle.style.display = 'none';
        box.style.display = 'flex';
    });

    toggle.addEventListener('click', () => {
        circle.style.display = 'flex';
        box.style.display = 'none';
    });

    function addMessage(text, type) {
        const msg = document.createElement('div');
        msg.className = `chat-msg ${type}`;
        msg.textContent = text;
        logs.appendChild(msg);
        logs.scrollTop = logs.scrollHeight;
    }

    submit.addEventListener('click', sendMessage);
    input.addEventListener('keypress', (e) => { if (e.key === 'Enter') sendMessage(); });

    function sendMessage() {
        const text = input.value.trim();
        if (!text) return;

        addMessage(text, 'user');
        input.value = '';

        // API Prep
        const formData = new FormData();
        formData.append('action', 'chat');
        formData.append('message', text);

        fetch('/doctor/ajax_engagement.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                addMessage(data.response, 'bot');
            } else {
                addMessage("I'm having trouble connecting. Please try again later.", 'bot');
            }
        })
        .catch(() => {
            addMessage("Service temporarily unavailable.", 'bot');
        });
    }
});
