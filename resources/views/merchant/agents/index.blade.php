@extends('merchant.layout.layout')

@section('content')
    <main class="flex-1 overflow-y-auto">
        <div class="container mx-auto px-4 py-8">
            <!-- Header -->
            <div class="mb-12 flex justify-between items-center">
                <div>
                    <h1 class="text-4xl font-bold text-gray-900">🏢 AI Executive Team</h1>
                    <p class="text-gray-600 mt-2">Hierarchical organization structure</p>
                </div>
                <a href="{{ route('merchant.agents.create') }}"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg transition shadow-lg">
                    <i class="fas fa-plus mr-2"></i> Create Agent
                </a>
            </div>

            <!-- Success Message -->
            @if ($message = Session::get('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    {{ $message }}
                </div>
            @endif

            @if ($agents->count() > 0)
            <!-- Pyramid Hierarchy View -->
            <div class="bg-gradient-to-b from-blue-50 to-purple-50 rounded-2xl p-12 border-2 border-blue-200">
                @php
                    $ceoAgents = $agents->filter(fn($a) => !$a->parent_id);
                    $managerAgents = $agents->filter(fn($a) => $a->parent_id && !$a->subAgents->count());
                    $teamAgents = $agents->filter(fn($a) => $a->subAgents->count());
                @endphp

                <!-- Level 1: CEO -->
                <div class="mb-16">
                    <h2 class="text-center text-2xl font-bold text-gray-800 mb-8">
                        <i class="fas fa-crown text-yellow-500 mr-2"></i> Executive Level
                    </h2>
                    <div class="flex justify-center gap-6 flex-wrap">
                        @foreach($ceoAgents as $ceo)
                            <a href="{{ route('merchant.agents.show', $ceo->id) }}" 
                                class="agent-card ceo-card group">
                                <div class="bg-gradient-to-br from-yellow-400 to-orange-500 text-white p-6 rounded-xl shadow-xl hover:shadow-2xl transition">
                                    <div class="text-3xl mb-2">👔</div>
                                    <h3 class="text-xl font-bold mb-1">{{ $ceo->name }}</h3>
                                    <p class="text-sm text-yellow-100 font-semibold mb-4">{{ $ceo->role }}</p>
                                    <div class="text-xs text-yellow-50 space-y-1">
                                        <div>📊 {{ $ceo->subAgents->count() }} Sub-agents</div>
                                        <div>📚 {{ $ceo->knowledge->count() }} Knowledge</div>
                                        <div>💬 {{ $ceo->chats->count() }} Chats</div>
                                    </div>
                                    <div class="mt-4 opacity-0 group-hover:opacity-100 transition">
                                        <span class="text-xs bg-white text-orange-600 px-3 py-1 rounded-full">View →</span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Connecting Line -->
                @if($ceoAgents->count() > 0 && $agents->filter(fn($a) => $a->parent_id)->count() > 0)
                    <div class="flex justify-center mb-8">
                        <div class="w-1 h-8 bg-gradient-to-b from-blue-400 to-purple-400"></div>
                    </div>
                @endif

                <!-- Level 2: Managers/Department Heads -->
                @php $managersByParent = $agents->filter(fn($a) => $a->parent_id)->groupBy('parent_id'); @endphp
                @if($managersByParent->count() > 0)
                    <div class="mb-16">
                        <h2 class="text-center text-2xl font-bold text-gray-800 mb-8">
                            <i class="fas fa-briefcase text-blue-500 mr-2"></i> Management Layer
                        </h2>
                        <div class="flex justify-center gap-4 flex-wrap">
                            @foreach($managersByParent as $parentId => $managers)
                                @foreach($managers as $manager)
                                    <a href="{{ route('merchant.agents.show', $manager->id) }}"
                                        class="agent-card manager-card group">
                                        <div class="bg-gradient-to-br from-blue-400 to-indigo-500 text-white p-5 rounded-lg shadow-lg hover:shadow-xl transition">
                                            <div class="text-2xl mb-2">💼</div>
                                            <h4 class="text-lg font-bold mb-1">{{ $manager->name }}</h4>
                                            <p class="text-xs text-blue-100 font-semibold mb-3">{{ $manager->role }}</p>
                                            <div class="text-xs text-blue-50 space-y-1 mb-4">
                                                <div>👥 {{ $manager->subAgents->count() }} Team members</div>
                                                <div>💬 {{ $manager->chats->count() }} Chats</div>
                                            </div>
                                            <div class="opacity-0 group-hover:opacity-100 transition">
                                                <span class="text-xs bg-white text-indigo-600 px-2 py-1 rounded">View →</span>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    <!-- Connecting Line -->
                    @if($teamAgents->count() > 0)
                        <div class="flex justify-center mb-8">
                            <div class="w-1 h-8 bg-gradient-to-b from-purple-400 to-pink-400"></div>
                        </div>
                    @endif
                @endif

                <!-- Level 3: Team Members -->
                @if($teamAgents->count() > 0)
                    <div>
                        <h2 class="text-center text-2xl font-bold text-gray-800 mb-8">
                            <i class="fas fa-users text-purple-500 mr-2"></i> Team Members
                        </h2>
                        <div class="flex justify-center gap-3 flex-wrap">
                            @foreach($teamAgents as $team)
                                @foreach($team->subAgents as $member)
                                    <a href="{{ route('merchant.agents.show', $member->id) }}"
                                        class="agent-card team-card group">
                                        <div class="bg-gradient-to-br from-purple-400 to-pink-400 text-white p-4 rounded-lg shadow-md hover:shadow-lg transition">
                                            <div class="text-xl mb-2">👤</div>
                                            <h5 class="font-bold mb-1">{{ $member->name }}</h5>
                                            <p class="text-xs text-purple-100 font-semibold">{{ $member->role }}</p>
                                            <div class="opacity-0 group-hover:opacity-100 transition mt-2">
                                                <span class="text-xs bg-white text-purple-600 px-2 py-1 rounded">View →</span>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- All Agents Grid (for management) -->
            <div class="mt-16">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">
                    <i class="fas fa-th-large mr-2"></i> All Agents
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($agents as $agent)
                        <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition group">
                            <!-- Agent Header -->
                            <div class="bg-gradient-to-r from-blue-500 to-purple-600 p-4 text-white">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="text-lg font-bold">{{ $agent->name }}</h3>
                                        <p class="text-sm text-blue-100">{{ $agent->role }}</p>
                                    </div>
                                    <span class="inline-block bg-white text-blue-600 px-3 py-1 rounded text-xs font-semibold">
                                        {{ $agent->is_active ? '✓ Active' : '✗ Inactive' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Agent Body -->
                            <div class="p-4">
                                @if ($agent->description)
                                    <p class="text-gray-600 text-sm mb-4">{{ Str::limit($agent->description, 100) }}</p>
                                @endif

                                <!-- Stats -->
                                <div class="grid grid-cols-3 gap-3 mb-4 pb-4 border-b">
                                    <div class="text-center">
                                        <p class="text-2xl font-bold text-blue-600">{{ $agent->subAgents->count() }}</p>
                                        <p class="text-xs text-gray-600">Sub-agents</p>
                                    </div>
                                    <div class="text-center">
                                        <p class="text-2xl font-bold text-purple-600">{{ $agent->knowledge->count() }}</p>
                                        <p class="text-xs text-gray-600">Knowledge</p>
                                    </div>
                                    <div class="text-center">
                                        <p class="text-2xl font-bold text-green-600">{{ $agent->chats->count() }}</p>
                                        <p class="text-xs text-gray-600">Chats</p>
                                    </div>
                                </div>

                                <!-- Tools -->
                                @if (!empty($agent->enabled_tools))
                                    <div class="mb-4">
                                        <p class="text-xs font-semibold text-gray-700 mb-2">Available Tools:</p>
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($agent->enabled_tools as $tool)
                                                <span class="inline-block bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs">
                                                    {{ str_replace('_', ' ', ucwords($tool)) }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- Actions -->
                                <div class="flex gap-2">
                                    <a href="{{ route('merchant.agents.show', $agent->id) }}"
                                        class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-3 rounded text-center text-sm transition">
                                        View
                                    </a>
                                    <a href="{{ route('merchant.agents.edit', $agent->id) }}"
                                        class="flex-1 bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-3 rounded text-center text-sm transition">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('merchant.agents.destroy', $agent->id) }}" style="flex: 1;"
                                        onsubmit="return confirm('Are you sure?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-3 rounded text-sm transition">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $agents->links() }}
                </div>
            </div>
        @else
            <div class="bg-gradient-to-br from-blue-50 to-purple-50 rounded-lg p-12 text-center border-2 border-dashed border-blue-200">
                <i class="fas fa-robot text-gray-400 text-6xl mb-4"></i>
                <h2 class="text-2xl font-bold text-gray-700 mb-2">No Agents Yet</h2>
                <p class="text-gray-600 mb-6">Create your first AI agent to build your executive team!</p>
                <a href="{{ route('merchant.agents.create') }}"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg transition shadow-lg">
                    <i class="fas fa-plus mr-2"></i> Create Your First Agent
                </a>
            </div>
        @endif
        </div>
    </main>

    <style>
        .agent-card {
            text-decoration: none !important;
        }
        .agent-card:hover {
            transform: translateY(-5px);
            text-decoration: none !important;
        }
        .ceo-card {
            min-width: 250px;
        }
        .manager-card {
            min-width: 200px;
        }
        .team-card {
            min-width: 160px;
        }
    </style>
@endsection
