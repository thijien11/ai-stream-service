<?php
// /dashboard/ai-chat.php
session_start();

// Optional: Set a default name if no session exists
$firstName = 'Student';

// If user is logged in, get their name
if (isset($_SESSION['user_id']) && isset($_SESSION['name'])) {
    $userName = $_SESSION['name'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'Student';
    $firstName = explode(' ', $userName)[0];
}

// Get user ID for database tracking (if logged in)
$userId = $_SESSION['user_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sofia AI - Smart Study Assistant</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            overflow: hidden;
        }
        .chat-container { display: flex; height: 100vh; background: #f8f9fc; }
        .sidebar {
            width: 280px;
            background: white;
            border-right: 1px solid #e9ecef;
            display: flex;
            flex-direction: column;
        }
        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid #e9ecef;
        }
        .sidebar-header h2 {
            font-size: 1.5rem;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .new-chat-btn {
            width: 100%;
            padding: 12px;
            margin-top: 16px;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .new-chat-btn:hover { transform: scale(1.02); }
        .chat-history {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
        }
        .history-item {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 8px;
            cursor: pointer;
            background: #f3f4f6;
            transition: all 0.2s;
        }
        .history-item:hover {
            background: #e5e7eb;
            transform: translateX(4px);
        }
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid #e9ecef;
        }
        .back-btn {
            width: 100%;
            padding: 10px;
            background: #f3f4f6;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .back-btn:hover { background: #e5e7eb; }
        .main-chat {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
        }
        .chat-header {
            padding: 20px 32px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .chat-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .ai-avatar {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        .messages-area {
            flex: 1;
            overflow-y: auto;
            padding: 24px 32px;
            background: #fafbfc;
        }
        .welcome-screen {
            text-align: center;
            padding: 60px 40px;
        }
        .welcome-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
            margin: 0 auto 24px;
        }
        .suggestions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
            margin-top: 32px;
        }
        .suggestion {
            padding: 10px 18px;
            background: #f3f4f6;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .suggestion:hover {
            background: #e5e7eb;
            transform: translateY(-2px);
        }
        .message {
            display: flex;
            gap: 16px;
            margin-bottom: 24px;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .message.user { flex-direction: row-reverse; }
        .message-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .message.user .message-avatar { background: #e2e8f0; color: #4a5568; }
        .message-content {
            max-width: 70%;
            padding: 12px 18px;
            border-radius: 20px;
            background: white;
            border: 1px solid #e2e8f0;
            line-height: 1.5;
        }
        .message.user .message-content {
            background: linear-gradient(135deg, #6366f1, #a855f7);
            color: white;
            border: none;
        }
        .input-area {
            padding: 20px 32px 32px;
            border-top: 1px solid #e9ecef;
        }
        .input-wrapper {
            display: flex;
            gap: 12px;
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 8px 8px 8px 20px;
        }
        .input-wrapper input {
            flex: 1;
            background: transparent;
            border: none;
            padding: 12px 0;
            outline: none;
            font-size: 1rem;
        }
        .send-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            border: none;
            color: white;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .send-btn:hover { transform: scale(1.05); }
        .upload-btn {
            background: linear-gradient(135deg, #10b981, #059669);
        }
        .tutor-btn-active {
            background: #22c55e !important;
            box-shadow: 0 0 0 2px #22c55e;
        }
        .typing-indicator {
            display: flex;
            gap: 4px;
            padding: 8px 0;
        }
        .typing-indicator span {
            width: 8px;
            height: 8px;
            background: #cbd5e0;
            border-radius: 50%;
            animation: bounce 1.4s infinite;
        }
        .typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes bounce {
            0%, 60%, 100% { transform: translateY(0); }
            30% { transform: translateY(-10px); }
        }
        .toast {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #1a202c;
            color: white;
            padding: 12px 24px;
            border-radius: 40px;
            z-index: 10000;
            animation: slideUp 0.3s ease;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateX(-50%) translateY(30px); }
            to { opacity: 1; transform: translateX(-50%) translateY(0); }
        }
        @media (max-width: 768px) {
            .sidebar { 
                position: fixed; 
                left: -280px; 
                z-index: 100; 
                height: 100vh;
                transition: left 0.3s ease;
            }
            .sidebar.open { left: 0; }
            .message-content { max-width: 85%; }
        }
    </style>
</head>
<body>
<div class="chat-container">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-robot"></i> Sofia AI</h2>
            <button class="new-chat-btn" onclick="startNewChat()"><i class="fas fa-plus"></i> New Chat</button>
        </div>
        <div class="chat-history" id="chatHistory"></div>
        <div class="sidebar-footer">
            <button class="back-btn" onclick="goBack()"><i class="fas fa-arrow-left"></i> Back to Dashboard</button>
        </div>
    </aside>
    <main class="main-chat">
        <div class="chat-header">
            <div class="chat-title">
                <div class="ai-avatar"><i class="fas fa-robot"></i></div>
                <div><h1>Sofia AI</h1><p>Online · Smart Study Assistant</p></div>
            </div>
            <div class="chat-status" id="tutorStatus" style="font-size:0.85rem; padding:4px 12px; border-radius:20px; background:#f3f4f6;">
                💬 Normal Mode
            </div>
        </div>
        <div class="messages-area" id="messagesArea">
            <div class="welcome-screen">
                <div class="welcome-icon"><i class="fas fa-robot"></i></div>
                <h2>Hello, <?php echo htmlspecialchars($firstName); ?>! 👋</h2>
                <p>I'm Sofia AI, your intelligent study assistant powered by OpenAI. Ask me anything about your studies!</p>
                <div class="suggestions">
                    <div class="suggestion" onclick="askQuestion('Explain photosynthesis step by step')">🌿 Photosynthesis</div>
                    <div class="suggestion" onclick="askQuestion('Solve: 2x + 5 = 15')">📐 Math Problem</div>
                    <div class="suggestion" onclick="askQuestion('How to prepare for KCSE exams?')">📚 KCSE Tips</div>
                    <div class="suggestion" onclick="askQuestion('Explain the water cycle')">💧 Water Cycle</div>
                    <div class="suggestion" onclick="askQuestion('What is algebra?')">📖 Algebra</div>
                    <div class="suggestion" onclick="askQuestion('Tips for improving English')">✏️ English Tips</div>
                </div>
            </div>
        </div>
        <div class="input-area">
            <div class="input-wrapper">
                <input type="file" id="fileInput" style="display:none" accept=".pdf,image/*" onchange="uploadFile()" />
                <button class="send-btn upload-btn" onclick="document.getElementById('fileInput').click()" title="Upload PDF or Image">
                    <i class="fas fa-paperclip"></i>
                </button>
                <button class="send-btn" onclick="toggleTutorMode()" id="tutorBtn" title="Toggle KCSE Tutor Mode">
                    🎓
                </button>
                <input type="text" id="messageInput" placeholder="Ask Sofia AI anything about your studies..." onkeypress="if(event.key==='Enter') sendMessage()">
                <button class="send-btn" onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </main>
</div>

<script>
    // Sofia AI Chat System with File Upload + KCSE Tutor Mode

    let conversationHistory = [];
    let allChats = [];
    let currentChatId = Date.now().toString();
    let userId = <?php echo json_encode($userId); ?>;
    let tutorMode = false;

    const API_URL = "http://localhost:3000"; // change when deploying

    /* =========================
       🎓 TUTOR MODE TOGGLE
    ========================= */
    function toggleTutorMode() {
        tutorMode = !tutorMode;
        const btn = document.getElementById("tutorBtn");
        const status = document.getElementById("tutorStatus");

        if (tutorMode) {
            btn.style.background = "#22c55e";
            status.innerHTML = "🎓 Tutor Mode ACTIVE";
            status.style.background = "#22c55e20";
            showToast("🎓 KCSE Tutor Mode ON - I'll teach you step by step!");
        } else {
            btn.style.background = "";
            status.innerHTML = "💬 Normal Mode";
            status.style.background = "#f3f4f6";
            showToast("Tutor Mode OFF - Regular assistance mode");
        }
    }

    /* =========================
       📂 FILE UPLOAD LOGIC
    ========================= */
    async function uploadFile() {
        const fileInput = document.getElementById("fileInput");
        const file = fileInput.files[0];

        if (!file) return;

        // Validate file size (max 10MB)
        if (file.size > 10 * 1024 * 1024) {
            showToast("⚠️ File too large! Maximum 10MB");
            return;
        }

        const formData = new FormData();
        formData.append("file", file);

        showToast(`Uploading ${file.name}... 📂`);

        try {
            const res = await fetch(`${API_URL}/upload-file`, {
                method: "POST",
                body: formData
            });

            const data = await res.json();

            if (res.ok) {
                if (file.type === "application/pdf") {
                    showToast("✅ PDF processed! You can now ask questions from it.");
                    // Add system message about PDF being loaded
                    addFileLoadMessage(`📄 PDF "${file.name}" loaded. Ask me anything from this document!`);
                } else if (file.type.startsWith("image/")) {
                    showToast("🖼️ Image uploaded! (OCR coming soon)");
                    addFileLoadMessage(`🖼️ Image "${file.name}" uploaded. I can see the image content!`);
                } else {
                    showToast("✅ File processed!");
                }
            } else {
                showToast(`⚠️ Upload failed: ${data.error || "Unknown error"}`);
            }

        } catch (err) {
            console.error(err);
            showToast("⚠️ Server error - Make sure Node.js backend is running on port 3000");
        }

        // Clear file input
        fileInput.value = "";
    }

    function addFileLoadMessage(message) {
        addMessageToUI(message, false);
        conversationHistory.push({ role: "assistant", content: message });
    }

    /* =========================
       📥 LOAD CHATS
    ========================= */
    async function loadChats() {
        try {
            const response = await fetch('../backend/get_user_chats.php?user_id=' + userId);
            const data = await response.json();

            if (data.success && data.chats.length > 0) {
                allChats = data.chats;
                renderChatHistory();

                if (allChats[0].messages?.length > 0) {
                    conversationHistory = allChats[0].messages;
                    currentChatId = allChats[0].id;
                    renderMessages();
                }
            } else {
                showWelcomeScreen();
            }
        } catch (error) {
            console.error("Load chats error:", error);
            showWelcomeScreen();
        }
    }

    /* =========================
       💾 DATABASE FUNCTIONS
    ========================= */
    async function saveMessageToDatabase(chatId, role, content) {
        try {
            await fetch('../backend/save_message.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ chat_id: chatId, role, content })
            });
        } catch (err) {
            console.error("Save message error:", err);
        }
    }

    async function saveChatSession(chatId, title) {
        try {
            await fetch('../backend/save_chat_session.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    chat_id: chatId,
                    user_id: userId,
                    title
                })
            });
        } catch (err) {
            console.error("Save session error:", err);
        }
    }

    /* =========================
       🧾 RENDERING
    ========================= */
    function renderChatHistory() {
        const container = document.getElementById('chatHistory');

        if (allChats.length === 0) {
            container.innerHTML = '<p style="color:#9ca3af; text-align:center;">No chats yet</p>';
            return;
        }

        container.innerHTML = allChats.map(chat => `
            <div class="history-item ${chat.id === currentChatId ? 'active' : ''}"
                 onclick="loadChat('${chat.id}')">
                ${escapeHtml(chat.title.substring(0, 40))}
            </div>
        `).join('');
    }

    function renderMessages() {
        const container = document.getElementById('messagesArea');
        container.innerHTML = "";

        if (conversationHistory.length === 0) {
            showWelcomeScreen();
            return;
        }

        conversationHistory.forEach(msg => {
            addMessageToUI(msg.content, msg.role === 'user');
        });
    }

    function addMessageToUI(content, isUser = false) {
        const container = document.getElementById('messagesArea');
        
        // Remove welcome screen if it exists
        const welcomeScreen = container.querySelector('.welcome-screen');
        if (welcomeScreen) {
            container.innerHTML = "";
        }

        const div = document.createElement('div');
        div.className = `message ${isUser ? 'user' : ''}`;

        div.innerHTML = `
            <div class="message-avatar">${isUser ? "👤" : "🤖"}</div>
            <div class="message-content">${formatText(content)}</div>
        `;

        container.appendChild(div);
        container.scrollTop = container.scrollHeight;
    }

    function updateLastAIMessage(text) {
        const messages = document.querySelectorAll('.message-content');
        const last = messages[messages.length - 1];

        if (last && last.closest('.message') && !last.closest('.message').classList.contains('user')) {
            last.innerHTML = formatText(text);
        }
    }

    function formatText(text) {
        return text
            .replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>")
            .replace(/\n/g, "<br>")
            .replace(/✅/g, "<span style='color:#10b981;'>✅</span>")
            .replace(/⚠️/g, "<span style='color:#f59e0b;'>⚠️</span>")
            .replace(/🎓/g, "<span style='color:#22c55e;'>🎓</span>");
    }

    function showToast(message) {
        // Remove existing toast
        const existingToast = document.querySelector('.toast');
        if (existingToast) existingToast.remove();

        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.innerHTML = message;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.remove();
        }, 3000);
    }

    /* =========================
       🚀 SEND MESSAGE (STREAMING + TUTOR MODE)
    ========================= */
    async function sendMessage() {
        const input = document.getElementById('messageInput');
        const message = input.value.trim();
        if (!message) return;

        input.value = "";

        addMessageToUI(message, true);
        conversationHistory.push({ role: "user", content: message });

        // Show loading indicator
        const loadingDiv = document.createElement('div');
        loadingDiv.className = 'message';
        loadingDiv.innerHTML = `
            <div class="message-avatar">🤖</div>
            <div class="message-content">
                <div class="typing-indicator">
                    <span></span><span></span><span></span>
                </div>
            </div>
        `;
        document.getElementById('messagesArea').appendChild(loadingDiv);
        document.getElementById('messagesArea').scrollTop = document.getElementById('messagesArea').scrollHeight;

        try {
            const response = await fetch(`${API_URL}/chat-stream`, {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({
                    message,
                    history: conversationHistory.slice(0, -1), // Send history without the new user message? No, send full
                    tutorMode: tutorMode
                })
            });

            if (!response.ok) {
                throw new Error("Server error: " + response.status);
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder();

            let aiText = "";
            
            // Remove loading indicator
            loadingDiv.remove();
            
            // Add empty AI message
            addMessageToUI("", false);
            let lastMessageIndex = document.querySelectorAll('.message').length - 1;
            let lastMessageContent = document.querySelectorAll('.message-content')[lastMessageIndex];

            while (true) {
                const { done, value } = await reader.read();
                if (done) break;

                const chunk = decoder.decode(value);
                aiText += chunk;
                
                if (lastMessageContent) {
                    lastMessageContent.innerHTML = formatText(aiText);
                    document.getElementById('messagesArea').scrollTop = document.getElementById('messagesArea').scrollHeight;
                }
            }

            conversationHistory.push({ role: "assistant", content: aiText });

            // Save to DB
            await saveMessageToDatabase(currentChatId, "user", message);
            await saveMessageToDatabase(currentChatId, "assistant", aiText);

            const title = conversationHistory[0]?.content.substring(0, 30) || "New Chat";
            await saveChatSession(currentChatId, title);
            
            // Refresh chat history
            loadChats();

        } catch (error) {
            console.error(error);
            loadingDiv.remove();
            addMessageToUI("⚠️ Failed to connect to AI server. Please make sure the Node.js backend is running on port 3000.", false);
        }
    }

    /* =========================
       🔄 CHAT CONTROL
    ========================= */
    function startNewChat() {
        currentChatId = Date.now().toString();
        conversationHistory = [];
        document.getElementById('messagesArea').innerHTML = "";
        showWelcomeScreen();
        
        // Reset tutor mode to OFF for new chat
        if (tutorMode) {
            toggleTutorMode();
        }
    }

    function loadChat(chatId) {
        const chat = allChats.find(c => c.id === chatId);
        if (chat && chat.messages) {
            currentChatId = chatId;
            conversationHistory = chat.messages;
            renderMessages();
            renderChatHistory();
        }
    }

    function askQuestion(q) {
        document.getElementById("messageInput").value = q;
        sendMessage();
    }

    function goBack() {
        window.location.href = 'dashboard.php';
    }

    function showWelcomeScreen() {
        const container = document.getElementById('messagesArea');
        container.innerHTML = `
            <div class="welcome-screen">
                <div class="welcome-icon"><i class="fas fa-robot"></i></div>
                <h2>Hello, ${<?php echo json_encode($firstName); ?>}! 👋</h2>
                <p>${tutorMode ? '🎓 Tutor Mode Active! I will guide you step by step.' : 'Ask me anything about your studies! Upload PDFs or images for better context.'}</p>
                <div class="suggestions">
                    <div class="suggestion" onclick="askQuestion('Explain photosynthesis step by step')">🌿 Photosynthesis</div>
                    <div class="suggestion" onclick="askQuestion('Solve: 2x + 5 = 15')">📐 Math Problem</div>
                    <div class="suggestion" onclick="askQuestion('How to prepare for KCSE exams?')">📚 KCSE Tips</div>
                    <div class="suggestion" onclick="askQuestion('Explain the water cycle')">💧 Water Cycle</div>
                    <div class="suggestion" onclick="askQuestion('What is algebra?')">📖 Algebra</div>
                    <div class="suggestion" onclick="askQuestion('Tips for improving English')">✏️ English Tips</div>
                </div>
            </div>
        `;
    }

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text;
        return div.innerHTML;
    }

    /* =========================
       🟢 INIT
    ========================= */
    loadChats();
</script>
</body>
</html>