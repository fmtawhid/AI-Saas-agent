@extends('merchant.layout.layout')

@section('content')
    <main class="flex-1 overflow-y-auto p-4 md:p-6">
        <div class="container mx-auto px-4 max-w-4xl">
            <!-- Header -->
            <div class="mb-8">
                <a href="{{ route('merchant.agents.show', $agent->id) }}" class="text-blue-600 hover:text-blue-800 mb-4 inline-block">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Agent
                </a>
                <h1 class="text-3xl font-bold text-gray-900">Edit Agent: {{ $agent->name }}</h1>
                <p class="text-gray-600 mt-2">Update agent settings and configuration</p>
            </div>

            <!-- Error Messages -->
            @if ($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Success Message -->
            @if ($message = Session::get('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    {{ $message }}
                </div>
            @endif

            <!-- Form -->
            <form method="POST" action="{{ route('merchant.agents.update', $agent->id) }}" class="bg-white rounded-lg shadow-md p-6">
                @csrf
                @method('PUT')

                <!-- Basic Information -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold mb-4 pb-2 border-b">Basic Information</h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-2">Agent Name *</label>
                            <input type="text" name="name" value="{{ old('name', $agent->name) }}"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"
                                placeholder="e.g., Chief Marketing Officer" required>
                            @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-2">Role *</label>
                            <select name="role"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"
                                required>
                                <option value="CEO" {{ $agent->role === 'CEO' ? 'selected' : '' }}>CEO (Chief Executive)</option>
                                <option value="CMO" {{ $agent->role === 'CMO' ? 'selected' : '' }}>CMO (Marketing)</option>
                                <option value="CFO" {{ $agent->role === 'CFO' ? 'selected' : '' }}>CFO (Finance)</option>
                                <option value="CTO" {{ $agent->role === 'CTO' ? 'selected' : '' }}>CTO (Technology)</option>
                                <option value="HR" {{ $agent->role === 'HR' ? 'selected' : '' }}>HR (Human Resources)</option>
                                <option value="CUSTOM" {{ $agent->role === 'CUSTOM' ? 'selected' : '' }}>Custom Role</option>
                            </select>
                            @error('role') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Description</label>
                        <textarea name="description" rows="2"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"
                            placeholder="Brief description of this agent's purpose">{{ old('description', $agent->description) }}</textarea>
                        @error('description') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- System Prompt -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold mb-4 pb-2 border-b">AI Personality & Instructions</h2>

                    <label class="block text-gray-700 font-bold mb-2">System Prompt *</label>
                    <p class="text-gray-600 text-sm mb-2">Define how this AI agent should behave and respond</p>
                    <textarea name="system_prompt" rows="8"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 font-mono text-sm"
                        placeholder="You are a Chief Marketing Officer responsible for..."
                        required>{{ old('system_prompt', $agent->system_prompt) }}</textarea>
                    @error('system_prompt') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror

                    <div class="mt-2 p-3 bg-blue-50 border border-blue-200 rounded text-sm text-blue-700">
                        <strong>Tip:</strong> Be specific about the agent's expertise, decision-making style, and communication tone.
                    </div>
                </div>

                <!-- Parent Agent Selection -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold mb-4 pb-2 border-b">Hierarchy</h2>

                    <label class="block text-gray-700 font-bold mb-2">Parent Agent (leave blank for CEO-level)</label>
                    <select name="parent_id"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                        <option value="">None - This is a CEO-level Agent</option>
                        @foreach ($parentAgents as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id', $agent->parent_id) == $parent->id ? 'selected' : '' }}>
                                {{ $parent->name }} ({{ $parent->role }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-gray-600 text-sm mt-2">Select a parent to make this a sub-agent that reports to another agent.</p>
                    @error('parent_id') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Tools & Permissions -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold mb-4 pb-2 border-b">Available Tools</h2>

                    <p class="text-gray-600 text-sm mb-4">Select which tools this agent can access</p>

                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                        @foreach ($availableTools as $tool)
                            <label class="flex items-center">
                                <input type="checkbox" name="enabled_tools[]" value="{{ $tool }}"
                                    {{ in_array($tool, old('enabled_tools', $agent->enabled_tools ?? [])) ? 'checked' : '' }}
                                    class="w-4 h-4 text-blue-600 rounded">
                                <span class="ml-2 text-gray-700 capitalize">{{ str_replace('_', ' ', $tool) }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('enabled_tools') <p class="text-red-500 text-sm mt-2">{{ $message }}</p> @enderror
                </div>

                <!-- Advanced Settings -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold mb-4 pb-2 border-b">Advanced Settings</h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-2">Model</label>
                            <input type="text" name="model_name" value="{{ old('model_name', $agent->model_name) }}"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"
                                placeholder="meta-llama/llama-3-8b-instruct:free">
                            <p class="text-gray-600 text-xs mt-1">Leave blank for default free model</p>
                            @error('model_name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-2">Avatar URL</label>
                            <input type="url" name="avatar_url" value="{{ old('avatar_url', $agent->avatar_url) }}"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"
                                placeholder="https://example.com/avatar.png">
                            @error('avatar_url') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" name="is_active" value="1"
                                {{ old('is_active', $agent->is_active) ? 'checked' : '' }}
                                class="w-4 h-4 text-blue-600 rounded">
                            <span class="ml-2 text-gray-700 font-medium">Agent is Active</span>
                        </label>
                        <p class="text-gray-600 text-sm mt-1">Uncheck to disable this agent</p>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex gap-4 pt-6 border-t">
                    <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg transition">
                        <i class="fas fa-save mr-2"></i> Update Agent
                    </button>
                    <a href="{{ route('merchant.agents.show', $agent->id) }}"
                        class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-lg transition">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>
@endsection
