@extends('merchant.layout.layout')

@section('content')
    <main class="flex-1 overflow-y-auto p-4 md:p-6">
        <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">AI Chat Interface</h1>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <!-- Left Sidebar: Agent List & Hierarchy -->
            <div class="lg:col-span-1">
                <!-- Agent List -->
                <div class="bg-white rounded-lg shadow-md p-4 mb-6">
                    <h2 class="text-lg font-bold mb-4">Your Agents</h2>
                    <div class="space-y-2" id="agent-list">
                        @foreach ($agents as $agent)
                            <button type="button" onclick="selectAgent({{ $agent->id }}, '{{ $agent->name }}')"
                                class="w-full text-left p-3 rounded-lg hover:bg-blue-100 transition agent-btn"
                                data-agent-id="{{ $agent->id }}">
                                <div class="font-semibold text-gray-800">{{ $agent->name }}</div>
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

            // Create new session and load history
            createSession();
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
                    loadChatHistory();
                }
            });
        }

        function loadChatHistory() {
            fetch(`/merchant/chat/agents/${currentAgentId}/history?session_id=${currentSessionId}&limit=50`, {
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data.length > 0) {
                    data.data.forEach(msg => {
                        addMessage(msg.message, msg.role);
                    });
                }
            })
            .catch(err => console.error('Error loading history:', err));
        }

        function sendMessage(e) {
            e.preventDefault();

            const message = document.getElementById('message-input').value.trim();
            if (!message || !currentAgentId) return;

            // Add user message to UI
            addMessage(message, 'user');
            document.getElementById('message-input').value = '';
            document.getElementById('send-btn').disabled = true;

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
                if (data.success) {
                    addMessage(data.message, 'assistant');
                    currentSessionId = data.session_id;
                } else {
                    const errorMsg = data.message || 'Unknown error occurred. Check API configuration.';
                    addMessage('❌ ' + errorMsg, 'error');
                    console.error('API Error:', errorMsg);
                }
            })
            .catch(err => {
                addMessage('❌ Network error: ' + err.message, 'error');
                console.error('Network Error:', err);
            })
            .finally(() => {
                document.getElementById('send-btn').disabled = false;
            });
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
            msgBubble.innerHTML = content;

            messageDiv.appendChild(msgBubble);
            container.appendChild(messageDiv);
            container.scrollTop = container.scrollHeight;
        }
    </script>

    <style>
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-slideIn {
            animation: slideIn 0.3s ease-out;
        }
    </style>
@endsection
