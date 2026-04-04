@extends('merchant.layout.layout')

@section('content')
    <main class="flex-1 overflow-y-auto p-4 md:p-6">
        <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">AI Chat Interface</h1>

        <div class="grid grid-cols-1 lg:grid-cols-6 gap-6">
            <!-- Left Sidebar: Agent List & Hierarchy -->
            <div class="lg:col-span-1">
                <!-- Agent List -->
                <div class="bg-white rounded-lg shadow-md p-4 mb-6">
                    <h2 class="text-lg font-bold mb-4">Your Agents</h2>
                    <div class="space-y-2" id="agent-list">
                        @foreach ($agents as $agent)
                            <button type="button" onclick="selectAgent({{ $agent->id }}, '{{ $agent->name }}')"
                                class="w-full text-left p-3 rounded-lg hover:bg-blue-100 transition agent-btn font-normal"
                                data-agent-id="{{ $agent->id }}">
                                <div class="font-medium text-gray-800">{{ $agent->name }}</div>
                                <div class="text-xs text-gray-600">{{ $agent->role }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Team Hierarchy -->
                <div class="bg-gradient-to-b from-blue-50 to-purple-50 rounded-lg shadow-md p-4 border-l-4 border-blue-500">
                    <h2 class="text-lg font-bold mb-4 text-gray-800">🏢 Team Hierarchy</h2>
                    <div id="hierarchy-diagram" class="text-sm space-y-3">
                        @php
                            $ceoAgents = $agents->filter(fn($a) => !$a->parent_id);
                        @endphp
                        
                        @foreach($ceoAgents as $ceo)
                            <div class="p-3 bg-yellow-100 border-l-4 border-yellow-500 rounded">
                                <div class="font-bold text-yellow-900">👔 {{ $ceo->name }} (CEO)</div>
                                @if($ceo->subAgents->count() > 0)
                                    <div class="ml-4 mt-2 space-y-1">
                                        @foreach($ceo->subAgents as $manager)
                                            <div class="p-2 bg-blue-50 rounded border-l-2 border-blue-400">
                                                <div class="font-semibold text-blue-900">💼 {{ $manager->name }}</div>
                                                @if($manager->subAgents->count() > 0)
                                                    <div class="ml-3 mt-1 space-y-1">
                                                        @foreach($manager->subAgents->take(3) as $team)
                                                            <div class="text-xs text-gray-700 p-1 bg-gray-100 rounded">👤 {{ $team->name }}</div>
                                                        @endforeach
                                                        @if($manager->subAgents->count() > 3)
                                                            <div class="text-xs italic text-gray-600">+{{ $manager->subAgents->count() - 3 }} more</div>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Chat History Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-4 h-full overflow-y-auto">
                    <h2 class="text-lg font-bold mb-4">Chat History</h2>
                    <div id="history-list" class="space-y-2">
                        <p class="text-gray-500 text-sm text-center py-4">Select an agent to view history</p>
                    </div>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-lg shadow-md overflow-hidden flex flex-col h-screen md:h-96 lg:h-screen">

                    <!-- Chat Header -->
                    <div class="bg-gradient-to-r from-blue-500 to-purple-600 text-white p-4">
                        <h3 id="chat-agent-name" class="text-lg font-bold">Select an agent to chat</h3>
                        <p id="chat-agent-role" class="text-sm text-blue-100"></p>
                    </div>

                    <!-- Messages Area -->
                    <div id="messages-container"
                        class="flex-1 overflow-y-auto p-4 space-y-4 bg-gray-50">
                        <div class="text-center text-gray-500 pt-8">
                            <i class="fas fa-comments text-4xl mb-4"></i>
                            <p>Select an agent and start chatting</p>
                        </div>
                    </div>

                    <!-- Message Input -->
                    <div class="border-t p-4 bg-white">
                        <form id="message-form" onsubmit="sendMessage(event)" class="flex gap-2">
                            <input type="text" id="message-input" placeholder="Type your message..."
                                class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"
                                disabled>
                            <button type="submit" id="send-btn"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg transition disabled:opacity-50"
                                disabled>
                                <i class="fas fa-send"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        let currentAgentId = null;
        let currentSessionId = null;
        let isLoading = false;
        let currentDisplayedSessionId = null; // Track which session is currently shown

        function selectAgent(agentId, agentName) {
            currentAgentId = agentId;
            currentSessionId = null;

            // Update UI
            document.querySelectorAll('.agent-btn').forEach(btn => btn.classList.remove('bg-blue-100'));
            event.target.closest('.agent-btn').classList.add('bg-blue-100');

            document.getElementById('chat-agent-name').textContent = agentName;
            document.getElementById('messages-container').innerHTML = '';
            document.getElementById('message-input').disabled = false;
            document.getElementById('send-btn').disabled = false;

            // Load chat history list for this agent
            loadAgentChatHistory();

            // Create new session and load history
            createSession();
        }

        function loadAgentChatHistory() {
            // Load all sessions/chats for this agent
            console.log('Loading chat history for agent:', currentAgentId);
            
            fetch(`/merchant/chat/agents/${currentAgentId}/history?limit=100`, {
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                }
            })
            .then(res => {
                console.log('History response status:', res.status);
                return res.json();
            })
            .then(data => {
                console.log('History data received:', data);
                
                const historyList = document.getElementById('history-list');
                if (!historyList) {
                    console.error('history-list element not found');
                    return;
                }
                
                historyList.innerHTML = '';

                if (!data.success) {
                    historyList.innerHTML = '<p class="text-red-500 text-sm text-center py-4">Error loading history: ' + (data.message || 'Unknown error') + '</p>';
                    return;
                }

                if (!data.data || data.data.length === 0) {
                    historyList.innerHTML = '<p class="text-gray-500 text-sm text-center py-6 px-2">No chat history yet. Start a conversation to see history here.</p>';
                    return;
                }

                // Group by session to show conversations
                const sessions = {};
                
                data.data.forEach(msg => {
                    const session = msg.session_id || 'no-session-' + msg.id;
                    if (!sessions[session]) {
                        sessions[session] = {
                            messages: [],
                            lastMessage: null,
                            timestamp: null
                        };
                    }
                    sessions[session].messages.push(msg);
                    sessions[session].timestamp = new Date(msg.created_at);
                    sessions[session].lastMessage = msg;
                });

                console.log('Sessions grouped:', Object.keys(sessions).length);

                // Sort sessions by most recent first
                const sortedSessions = Object.entries(sessions)
                    .sort((a, b) => new Date(b[1].timestamp) - new Date(a[1].timestamp));

                console.log('Displaying', sortedSessions.length, 'sessions');

                // Display each conversation
                sortedSessions.forEach(([sessionId, session]) => {
                    const lastMsg = session.lastMessage;
                    const msgPreview = lastMsg.message.substring(0, 40) + (lastMsg.message.length > 40 ? '...' : '');
                    const senderLabel = lastMsg.role === 'user' ? '👤' : '🤖';
                    const timeAgo = getTimeAgo(new Date(lastMsg.created_at));
                    
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-left p-3 rounded hover:bg-blue-100 transition text-sm bg-gray-50 border border-gray-200 mb-2 hover:shadow-md';
                    btn.innerHTML = `
                        <div class="flex items-start gap-2">
                            <span class="text-lg">${senderLabel}</span>
                            <div class="flex-1 min-w-0">
                                <div class="truncate font-medium text-gray-800">${msgPreview}</div>
                                <div class="text-xs text-gray-600">${session.messages.length} messages • ${timeAgo}</div>
                            </div>
                        </div>
                    `;
                    btn.onclick = () => {
                        console.log('Clicked session:', sessionId);
                        loadChatSession(sessionId);
                    };
                    historyList.appendChild(btn);
                });
            })
            .catch(err => {
                console.error('Error loading chat history:', err);
                const historyList = document.getElementById('history-list');
                if (historyList) {
                    historyList.innerHTML = '<p class="text-red-500 text-sm text-center py-4">Error: ' + err.message + '</p>';
                }
            });
        }

        function getTimeAgo(date) {
            const seconds = Math.floor((new Date() - date) / 1000);
            
            if (seconds < 60) return 'just now';
            const minutes = Math.floor(seconds / 60);
            if (minutes < 60) return `${minutes}m ago`;
            const hours = Math.floor(minutes / 60);
            if (hours < 24) return `${hours}h ago`;
            const days = Math.floor(hours / 24);
            return `${days}d ago`;
        }

        function loadChatSession(sessionId) {
            console.log('Loading chat session:', sessionId);
            currentSessionId = sessionId;
            currentDisplayedSessionId = sessionId;
            
            const container = document.getElementById('messages-container');
            container.innerHTML = '<div class="text-center text-gray-500 py-8"><div class="inline-block"><div class="bounce-loading">⏳ Loading conversation...</div></div></div>';
            
            // Highlight the selected session in the sidebar
            document.querySelectorAll('#history-list button').forEach(btn => {
                btn.classList.remove('bg-blue-100', 'border-blue-400', 'font-semibold');
                btn.classList.add('bg-gray-50', 'border-gray-200');
            });
            
            // Build URL based on session type
            let url = `/merchant/chat/agents/${currentAgentId}/history?limit=100`;
            
            // If session ID is a real UUID (not a fake 'no-session' one), filter by it
            if (!sessionId.startsWith('no-session-')) {
                url += `&session_id=${encodeURIComponent(sessionId)}`;
                console.log('Fetching with session_id filter:', sessionId);
            } else {
                console.log('Loading all messages (no session_id filter)');
            }
            
            fetch(url, {
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                }
            })
            .then(res => res.json())
            .then(data => {
                console.log('History response:', data);
                
                if (!data.success) {
                    container.innerHTML = '<div class="text-center text-red-500 py-4">Error: ' + (data.message || 'Unknown error') + '</div>';
                    return;
                }
                
                if (!data.data || data.data.length === 0) {
                    container.innerHTML = '<div class="text-center text-gray-500 py-4">No messages in this conversation</div>';
                    return;
                }
                
                // If filtering by session ID, just show those messages
                // If not filtering, we need to re-group and show only messages for this session
                let messagesToShow = data.data;
                
                if (sessionId.startsWith('no-session-')) {
                    // Extract message ID from fake session
                    const messageId = sessionId.replace('no-session-', '');
                    // Filter to show only this message (or other messages without session_id)
                    messagesToShow = data.data.filter(msg => !msg.session_id);
                    console.log('Filtered to', messagesToShow.length, 'messages without session_id');
                }
                
                container.innerHTML = ''; // Clear loading
                
                // Sort messages by timestamp (oldest first)
                const messages = messagesToShow.sort((a, b) => 
                    new Date(a.created_at) - new Date(b.created_at)
                );
                
                console.log('Displaying', messages.length, 'messages');
                
                // Add each message to the chat
                messages.forEach(msg => {
                    console.log('Adding:', msg.role, msg.message.substring(0, 50));
                    addMessage(msg.message, msg.role);
                });
                
                // Scroll to bottom
                setTimeout(() => {
                    container.scrollTop = container.scrollHeight;
                }, 100);
                
                // Highlight the clicked button
                const historyButtons = document.querySelectorAll('#history-list button');
                historyButtons.forEach(btn => {
                    if (btn.textContent.includes(messagesToShow[0]?.message?.substring(0, 40) || '')) {
                        btn.classList.remove('bg-gray-50', 'border-gray-200');
                        btn.classList.add('bg-blue-100', 'border-blue-400', 'font-semibold');
                    }
                });
            })
            .catch(err => {
                console.error('Error loading session:', err);
                container.innerHTML = '<div class="text-center text-red-500 py-4">Error: ' + err.message + '</div>';
            });
        }

        function createSession() {
            fetch(`/merchant/chat/agents/${currentAgentId}/session`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    currentSessionId = data.session_id;
                }
            });
        }

        function sendMessage(e) {
            e.preventDefault();

            const message = document.getElementById('message-input').value.trim();
            if (!message || !currentAgentId || isLoading) return;

            // Add user message to UI
            addMessage(message, 'user');
            document.getElementById('message-input').value = '';
            
            // Disable input and button during processing
            const sendBtn = document.getElementById('send-btn');
            const msgInput = document.getElementById('message-input');
            sendBtn.disabled = true;
            msgInput.disabled = true;
            isLoading = true;

            // Show typing indicator
            showTypingIndicator();

            // Send to backend
            fetch(`/merchant/chat/agents/${currentAgentId}/message`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    message: message,
                    session_id: currentSessionId
                })
            })
            .then(res => res.json())
            .then(data => {
                console.log('Response:', data);
                removeTypingIndicator();
                
                if (data.success) {
                    addMessageWithWritingEffect(data.message, 'assistant');
                    currentSessionId = data.session_id;
                    loadAgentChatHistory();
                } else {
                    const errorMsg = data.message || 'Unknown error occurred. Check API configuration.';
                    addMessage('❌ ' + errorMsg, 'error');
                    console.error('API Error:', errorMsg);
                }
            })
            .catch(err => {
                removeTypingIndicator();
                addMessage('❌ Network error: ' + err.message, 'error');
                console.error('Network Error:', err);
            })
            .finally(() => {
                sendBtn.disabled = false;
                msgInput.disabled = false;
                sendBtn.innerHTML = '<i class="fas fa-send"></i>';
                isLoading = false;
            });
        }

        function showTypingIndicator() {
            const container = document.getElementById('messages-container');
            const typingDiv = document.createElement('div');
            typingDiv.id = 'typing-indicator';
            typingDiv.className = 'flex justify-start animate-slideIn';
            typingDiv.innerHTML = `
                <div class="bg-gray-300 text-gray-800 px-4 py-2 rounded-lg rounded-bl-none max-w-xs">
                    <div class="flex space-x-1">
                        <span class="w-2 h-2 bg-gray-600 rounded-full animate-bounce"></span>
                        <span class="w-2 h-2 bg-gray-600 rounded-full animate-bounce" style="animation-delay: 0.1s"></span>
                        <span class="w-2 h-2 bg-gray-600 rounded-full animate-bounce" style="animation-delay: 0.2s"></span>
                    </div>
                </div>
            `;
            container.appendChild(typingDiv);
            container.scrollTop = container.scrollHeight;
        }

        function removeTypingIndicator() {
            const indicator = document.getElementById('typing-indicator');
            if (indicator) {
                indicator.remove();
            }
        }

        function addMessage(content, role) {
            const container = document.getElementById('messages-container');

            // Remove empty state if it exists
            const emptyState = container.querySelector('.text-center');
            if (emptyState) emptyState.remove();

            const messageDiv = document.createElement('div');
            messageDiv.className = `flex ${role === 'user' ? 'justify-end' : 'justify-start'} animate-slideIn`;

            const msgBubble = document.createElement('div');
            msgBubble.className = `max-w-xs px-4 py-2 rounded-lg text-sm ${
                role === 'user' ? 'bg-blue-600 text-white rounded-br-none' :
                role === 'error' ? 'bg-red-100 text-red-700 border border-red-400' :
                'bg-gray-300 text-gray-800 rounded-bl-none'
            }`;
            msgBubble.textContent = content;

            messageDiv.appendChild(msgBubble);
            container.appendChild(messageDiv);
            container.scrollTop = container.scrollHeight;
        }

        function addMessageWithWritingEffect(content, role) {
            const container = document.getElementById('messages-container');

            const messageDiv = document.createElement('div');
            messageDiv.className = `flex ${role === 'user' ? 'justify-end' : 'justify-start'} animate-slideIn`;

            const msgBubble = document.createElement('div');
            msgBubble.className = `max-w-xs px-4 py-2 rounded-lg text-sm ${
                role === 'user' ? 'bg-blue-600 text-white rounded-br-none' :
                'bg-gray-300 text-gray-800 rounded-bl-none'
            }`;

            messageDiv.appendChild(msgBubble);
            container.appendChild(messageDiv);

            // Type out the message character by character
            let index = 0;
            const typeInterval = setInterval(() => {
                if (index < content.length) {
                    msgBubble.textContent += content[index];
                    index++;
                    container.scrollTop = container.scrollHeight;
                } else {
                    clearInterval(typeInterval);
                }
            }, 15); // Adjust speed (lower = faster)
        }
    </script>

    <style>
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        
        .animate-slideIn {
            animation: slideIn 0.3s ease-out;
        }
        
        .animate-bounce {
            animation: bounce 1s infinite;
        }
    </style>
@endsection
