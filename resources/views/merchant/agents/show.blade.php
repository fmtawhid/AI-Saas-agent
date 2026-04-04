@extends('merchant.layout.layout')

@section('content')
<style>
    .transition-transform {
        transition: transform 0.3s ease-in-out;
    }
    
    .rotate-90 {
        transform: rotate(90deg);
    }
</style>
    <main class="flex-1 overflow-y-auto p-4 md:p-6">
        <div class="container mx-auto px-4 max-w-6xl">
            <!-- Header with Back Button -->
            <div class="mb-8 flex justify-between items-start">
                <div>
                    <a href="{{ route('merchant.agents.index') }}" class="text-blue-600 hover:text-blue-800 mb-4 inline-block">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Agents
                    </a>
                    <h1 class="text-3xl font-bold text-gray-900">{{ $agent->name }}</h1>
                    <p class="text-gray-600 mt-1">
                        <span class="inline-block bg-blue-100 text-blue-800 px-3 py-1 rounded text-sm font-semibold mr-2">
                            {{ $agent->role }}
                        </span>
                        @if($agent->parent_id)
                            <span class="text-gray-700">Reports to: 
                                <a href="{{ route('merchant.agents.show', $agent->parentAgent->id) }}" class="text-blue-600 hover:underline">
                                    {{ $agent->parentAgent->name }}
                                </a>
                            </span>
                        @else
                            <span class="text-gray-700 font-semibold">CEO Level Agent</span>
                        @endif
                    </p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('merchant.agents.edit', $agent->id) }}"
                        class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-4 rounded-lg transition">
                        <i class="fas fa-edit mr-2"></i> Edit
                    </a>
                    <form method="POST" action="{{ route('merchant.agents.destroy', $agent->id) }}" style="display: inline;"
                        onsubmit="return confirm('Are you sure you want to delete this agent?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg transition">
                            <i class="fas fa-trash mr-2"></i> Delete
                        </button>
                    </form>
                </div>
            </div>

            <!-- Success Message -->
            @if ($message = Session::get('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    {{ $message }}
                </div>
            @endif

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Agent Details -->
                <div class="lg:col-span-2">
                    <!-- Basic Info Card -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-xl font-bold mb-4 pb-2 border-b">Agent Information</h2>
                        
                        @if($agent->description)
                            <div class="mb-4">
                                <p class="text-gray-600 text-sm font-semibold">Description</p>
                                <p class="text-gray-800">{{ $agent->description }}</p>
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <p class="text-gray-600 text-sm font-semibold">Model</p>
                                <p class="text-gray-800 font-mono text-sm">{{ $agent->model_name }}</p>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm font-semibold">Status</p>
                                <span class="inline-block {{ $agent->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }} px-3 py-1 rounded text-sm font-semibold">
                                    {{ $agent->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <p class="text-gray-600 text-sm font-semibold">System Prompt</p>
                            <div class="bg-gray-50 p-3 rounded border border-gray-200 font-mono text-xs text-gray-800 max-h-40 overflow-y-auto">
                                {{ $agent->system_prompt }}
                            </div>
                        </div>
                    </div>

                    <!-- Tools Card -->
                    @if(!empty($agent->enabled_tools))
                        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                            <h3 class="text-lg font-bold mb-4 pb-2 border-b">Available Tools</h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach($agent->enabled_tools as $tool)
                                    <span class="inline-block bg-blue-100 text-blue-800 px-3 py-1 rounded text-sm font-semibold">
                                        {{ str_replace('_', ' ', ucwords($tool)) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Knowledge Base Card -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <div class="flex justify-between items-center mb-4 pb-2 border-b">
                            <h3 class="text-lg font-bold">Knowledge Base ({{ $agent->knowledge->count() }})</h3>
                            <button onclick="toggleKnowledgeForm()" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm">
                                <i class="fas fa-plus mr-1"></i> Add Knowledge
                            </button>
                        </div>

                        <!-- Add Knowledge Form -->
                        <div id="knowledge-form" class="hidden mb-6 p-4 bg-gray-50 border-2 border-green-300 rounded-lg">
                            <form method="POST" action="{{ route('merchant.agents.knowledge.add', $agent->id) }}" class="space-y-4">
                                @csrf
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Title (optional)</label>
                                    <input type="text" name="title" placeholder="e.g., Company Handbook, Product Info" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Content Type</label>
                                    <select name="data_type" onchange="updateKnowledgeType()" id="data_type" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500">
                                        <option value="text">Text/Content</option>
                                        <option value="context">Context Information</option>
                                        <option value="url">URL/Link</option>
                                    </select>
                                </div>

                                <div id="content-field">
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Content</label>
                                    <textarea name="content" id="content-input" placeholder="Paste knowledge content..." 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500 h-24"></textarea>
                                </div>

                                <div id="url-field" class="hidden">
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">URL</label>
                                    <input type="url" name="source_url" id="url-input" placeholder="https://example.com"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500">
                                </div>

                                <div class="flex gap-2">
                                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded">
                                        <i class="fas fa-save mr-2"></i> Save Knowledge
                                    </button>
                                    <button type="button" onclick="toggleKnowledgeForm()" class="bg-gray-400 hover:bg-gray-500 text-white font-bold py-2 px-6 rounded">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Knowledge List -->
                        @if($agent->knowledge->count() > 0)
                            <div class="space-y-3">
                                @foreach($agent->knowledge as $knowledge)
                                    <div class="p-4 bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg border border-green-200 hover:border-green-400 transition group">
                                        <div class="flex justify-between items-start mb-2">
                                            <div>
                                                <span class="inline-block bg-green-500 text-white px-2 py-1 rounded text-xs font-bold mr-2">
                                                    {{ strtoupper($knowledge->data_type) }}
                                                </span>
                                                <h4 class="inline-block text-sm font-bold text-gray-800">{{ $knowledge->title }}</h4>
                                            </div>
                                            <form method="POST" action="{{ route('merchant.agents.knowledge.remove', [$agent->id, $knowledge->id]) }}" style="display: inline;" onsubmit="return confirm('Delete this knowledge?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 opacity-0 group-hover:opacity-100">
                                                    <i class="fas fa-trash text-sm"></i>
                                                </button>
                                            </form>
                                        </div>
                                        <p class="text-xs text-gray-600 mb-2">
                                            Added {{ $knowledge->created_at ? $knowledge->created_at->diffForHumans() : 'just now' }}
                                        </p>
                                        <p class="text-sm text-gray-700 line-clamp-2">
                                            {{ $knowledge->data_type === 'url' ? $knowledge->source_url : Str::limit($knowledge->content, 150) }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-book text-4xl mb-2"></i>
                                <p>No knowledge added yet. Click "Add Knowledge" to train this agent.</p>
                            </div>
                        @endif
                    </div>

                    <!-- Sub-Agents Card -->
                    @if($agent->subAgents->count() > 0)
                        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                            <h3 class="text-lg font-bold mb-4 pb-2 border-b">Sub-Agents ({{ $agent->subAgents->count() }})</h3>
                            <div class="space-y-3">
                                @foreach($agent->subAgents as $subAgent)
                                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded border border-gray-200">
                                        <div>
                                            <p class="font-semibold text-gray-800">{{ $subAgent->name }}</p>
                                            <p class="text-sm text-gray-600">{{ $subAgent->role }}</p>
                                        </div>
                                        <a href="{{ route('merchant.agents.show', $subAgent->id) }}"
                                            class="text-blue-600 hover:text-blue-800">
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- Stats Card -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-lg font-bold mb-4 pb-2 border-b">Statistics</h3>
                        
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Total Chats</span>
                                <span class="text-2xl font-bold text-blue-600">{{ $agent->chats->count() }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Knowledge Base</span>
                                <span class="text-2xl font-bold text-purple-600">{{ $agent->knowledge->count() }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Sub-Agents</span>
                                <span class="text-2xl font-bold text-green-600">{{ $agent->subAgents->count() }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions Card -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-lg font-bold mb-4 pb-2 border-b">Quick Actions</h3>
                        
                        <a href="{{ route('merchant.chat.index') }}"
                            class="w-full block text-center bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition mb-2">
                            <i class="fas fa-comments mr-2"></i> Chat with Agent
                        </a>
                        <button onclick="testAgent({{ $agent->id }})"
                            class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition">
                            <i class="fas fa-flask mr-2"></i> Test Agent
                        </button>
                    </div>

                    <!-- Created Info -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-lg font-bold mb-4 pb-2 border-b">Details</h3>
                        
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="text-gray-600">Created</p>
                                <p class="text-gray-800 font-semibold">{{ $agent->created_at->format('M d, Y H:i') }}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Last Updated</p>
                                <p class="text-gray-800 font-semibold">{{ $agent->updated_at->format('M d, Y H:i') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Chats Section -->
            @if($recentChats->count() > 0)
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-4 pb-2 border-b">
                        <h3 class="text-lg font-bold">Conversation History</h3>
                        <button onclick="toggleAllConversations()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                            <i class="fas fa-expand mr-1"></i> Show All
                        </button>
                    </div>
                    
                    <!-- Conversations Grouped by Session -->
                    <div id="conversations-container" class="space-y-4">
                        @php
                            // Group messages by session_id
                            $groupedChats = $recentChats->groupBy('session_id');
                            $sessionCount = $groupedChats->count();
                        @endphp

                        @forelse($groupedChats as $sessionId => $messages)
                            @php
                                $messageCount = $messages->count();
                                $firstMessage = $messages->first();
                                $lastMessage = $messages->last();
                                $sessionLabel = $sessionId ?? 'Unsaved Session';
                                $displaySessionLabel = $sessionId ? substr($sessionId, 0, 8) . '...' : 'Unsaved';
                            @endphp
                            
                            <div class="border border-gray-300 rounded-lg overflow-hidden">
                                <!-- Session Header (Collapsible) -->
                                <div class="bg-gradient-to-r from-blue-50 to-purple-50 p-4 cursor-pointer hover:from-blue-100 hover:to-purple-100 transition" 
                                     onclick="toggleSession('session-{{ $loop->index }}')">
                                    <div class="flex justify-between items-center">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-chevron-right transition-transform" id="toggle-session-{{ $loop->index }}"></i>
                                                <span class="font-semibold text-gray-800">Session {{ $loop->iteration }}</span>
                                                <span class="bg-blue-200 text-blue-800 px-2 py-0.5 rounded text-xs font-bold">{{ $messageCount }} messages</span>
                                            </div>
                                            <p class="text-xs text-gray-600 mt-1 ml-6">
                                                ID: {{ $displaySessionLabel }} • 
                                                First: {{ $firstMessage->created_at->format('M d, H:i') }} • 
                                                Last: {{ $lastMessage->created_at->diffForHumans() }}
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-2xl font-bold text-gray-400">{{ $messageCount }}</p>
                                            <p class="text-xs text-gray-600">messages</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Messages Table (Collapsible Content) -->
                                <div id="session-{{ $loop->index }}" class="hidden">
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-sm">
                                            <thead class="bg-gray-100 border-b-2 border-gray-300">
                                                <tr>
                                                    <th class="px-4 py-2 text-left font-semibold text-gray-700">#</th>
                                                    <th class="px-4 py-2 text-left font-semibold text-gray-700">Sender</th>
                                                    <th class="px-4 py-2 text-left font-semibold text-gray-700">Message</th>
                                                    <th class="px-4 py-2 text-left font-semibold text-gray-700">Time</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($messages as $message)
                                                    <tr class="border-b border-gray-200 hover:bg-gray-50 transition">
                                                        <td class="px-4 py-2 text-gray-600 font-mono text-xs">{{ $loop->iteration }}</td>
                                                        <td class="px-4 py-2">
                                                            <span class="inline-block {{ $message->sender_role === 'user' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' }} px-2 py-1 rounded text-xs font-bold">
                                                                {{ $message->sender_role === 'user' ? '👤 User' : '🤖 ' . $agent->name }}
                                                            </span>
                                                        </td>
                                                        <td class="px-4 py-2 text-gray-800 max-w-2xl">
                                                            <div class="line-clamp-2 text-gray-700">{{ $message->message }}</div>
                                                            @if(strlen($message->message) > 150)
                                                                <button onclick="showFullMessage({{ $message->id }}, window.event)" class="text-blue-600 hover:underline text-xs mt-1">
                                                                    Show more...
                                                                </button>
                                                            @endif
                                                        </td>
                                                        <td class="px-4 py-2 text-gray-600 text-xs whitespace-nowrap">
                                                            {{ $message->created_at->format('M d, H:i:s') }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-2"></i>
                                <p>No conversations yet</p>
                            </div>
                        @endforelse
                    </div>

                    <!-- Load More Button -->
                    @if($agent->chats()->count() > $recentChats->count())
                        <div class="mt-6 text-center">
                            <a href="{{ route('merchant.chat.index') }}"
                                class="inline-block text-blue-600 hover:text-blue-800 font-semibold px-4 py-2 border border-blue-600 rounded-lg hover:bg-blue-50 transition">
                                <i class="fas fa-comments mr-2"></i>
                                View All {{ $agent->chats()->count() }} Messages in Chat
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </main>

    <script>
        function testAgent(agentId) {
            const message = prompt('Enter a test message for the agent:');
            if (!message) return;

            fetch(`/merchant/agents/${agentId}/test`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({ message })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Agent Response:\n\n' + data.message);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(err => alert('Error: ' + err.message));
        }

        function toggleKnowledgeForm() {
            const form = document.getElementById('knowledge-form');
            form.classList.toggle('hidden');
            if (!form.classList.contains('hidden')) {
                document.querySelector('input[name="title"]').focus();
            }
        }

        function updateKnowledgeType() {
            const type = document.getElementById('data_type').value;
            const contentField = document.getElementById('content-field');
            const urlField = document.getElementById('url-field');

            if (type === 'url') {
                contentField.classList.add('hidden');
                urlField.classList.remove('hidden');
                document.getElementById('url-input').required = true;
                document.getElementById('content-input').removeAttribute('required');
            } else {
                contentField.classList.remove('hidden');
                urlField.classList.add('hidden');
                document.getElementById('content-input').required = true;
                document.getElementById('url-input').removeAttribute('required');
            }
        }

        // Conversation collapsing functionality
        function toggleSession(sessionId) {
            const element = document.getElementById(sessionId);
            const toggleIcon = document.getElementById('toggle-' + sessionId);
            
            if (element.classList.contains('hidden')) {
                element.classList.remove('hidden');
                toggleIcon.classList.add('rotate-90');
            } else {
                element.classList.add('hidden');
                toggleIcon.classList.remove('rotate-90');
            }
        }

        function toggleAllConversations() {
            const containers = document.querySelectorAll('[id^="session-"]');
            const toggleIcons = document.querySelectorAll('[id^="toggle-session-"]');
            
            let allShown = true;
            containers.forEach(el => {
                if (el.classList.contains('hidden')) {
                    allShown = false;
                }
            });

            if (allShown) {
                // Hide all
                containers.forEach(el => el.classList.add('hidden'));
                toggleIcons.forEach(icon => icon.classList.remove('rotate-90'));
            } else {
                // Show all
                containers.forEach(el => el.classList.remove('hidden'));
                toggleIcons.forEach(icon => icon.classList.add('rotate-90'));
            }
        }

        // Show full message in modal
        function showFullMessage(messageId, event) {
            event.stopPropagation();
            
            // Find the message row and get the full text
            const row = event.target.closest('tr');
            const messageCell = row.querySelector('td:nth-child(3) div');
            const fullText = messageCell.textContent.trim();
            
            // Get sender info
            const senderBadge = row.querySelector('td:nth-child(2) span').textContent;
            const timeCell = row.querySelector('td:nth-child(4)').textContent.trim();
            
            // Create and show modal
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4';
            modal.innerHTML = `
                <div class="bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-96 overflow-y-auto p-6">
                    <div class="flex justify-between items-start mb-4">
                        <h2 class="text-xl font-bold text-gray-900">Full Message</h2>
                        <button onclick="this.closest('.fixed').remove()" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">
                            ×
                        </button>
                    </div>
                    
                    <div class="mb-4 pb-4 border-b border-gray-200">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-sm font-semibold text-gray-600">${senderBadge}</span>
                            <span class="text-xs text-gray-500">${timeCell}</span>
                        </div>
                    </div>
                    
                    <div class="text-gray-800 whitespace-pre-wrap text-sm font-mono bg-gray-50 p-4 rounded border border-gray-200">
${escapeHtml(fullText)}
                    </div>
                    
                    <div class="mt-4 flex gap-2">
                        <button onclick="copyToClipboard('${escapeHtml(fullText)}')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded text-sm font-semibold transition">
                            <i class="fas fa-copy mr-2"></i> Copy
                        </button>
                        <button onclick="this.closest('.fixed').remove()" class="bg-gray-400 hover:bg-gray-500 text-white px-4 py-2 rounded text-sm font-semibold transition">
                            Close
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            modal.onclick = function(e) {
                if (e.target === modal) modal.remove();
            };
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Message copied to clipboard!');
            }).catch(err => {
                alert('Failed to copy: ' + err.message);
            });
        }

        function escapeHtml(unsafe) {
            return unsafe
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
    </script>
@endsection
