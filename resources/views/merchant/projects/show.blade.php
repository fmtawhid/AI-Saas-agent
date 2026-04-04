@extends('merchant.layout.layout')

@section('content')
<main class="flex-1 overflow-y-auto p-4 md:p-6 bg-gray-50">
    <div class="max-w-6xl mx-auto">
        <!-- Back Button -->
        <a href="{{ route('merchant.projects.index') }}" class="inline-flex items-center text-primary-600 hover:text-primary-700 mb-6">
            <i class="fas fa-arrow-left mr-2"></i> Back to Projects
        </a>

        <!-- Alerts -->
        @if(session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg flex justify-between items-center">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.style.display='none'" class="text-green-700 font-bold">×</button>
            </div>
        @endif

        <!-- Project Header Card -->
        <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-6">
            <!-- Image -->
            <div class="relative h-80 bg-gray-200 overflow-hidden">
                @if($project->image)
                    <img src="{{ asset('storage/' . $project->image) }}" alt="{{ $project->title }}" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-primary-100 to-primary-50">
                        <i class="fas fa-image text-primary-200 text-6xl"></i>
                    </div>
                @endif

                <!-- Status Badge -->
                <div class="absolute top-4 right-4">
                    <div class="bg-blue-500 text-white px-4 py-2 rounded-full font-semibold">
                        {{ ucfirst($project->status) }}
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="p-8">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h1 class="text-4xl font-bold text-gray-800 mb-2">{{ $project->title ?? 'Untitled Project' }}</h1>
                        <p class="text-gray-600 text-lg">{{ $project->description ?? 'No description available' }}</p>
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ route('merchant.projects.edit', $project->id) }}" class="px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white font-semibold rounded-lg transition duration-300">
                            <i class="fas fa-edit mr-2"></i>Edit
                        </a>
                        <form action="{{ route('merchant.projects.destroy', $project->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this project?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-lg transition duration-300">
                                <i class="fas fa-trash mr-2"></i>Delete
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Project Details Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8 py-6 border-y border-gray-200">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-calendar text-primary-600 mr-3"></i> Timeline
                        </h3>
                        <div class="space-y-3">
                            @if($project->start_date)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Start Date:</span>
                                    <span class="font-semibold text-gray-800">{{ $project->start_date->format('F d, Y') }}</span>
                                </div>
                            @endif
                            @if($project->end_date)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">End Date:</span>
                                    <span class="font-semibold text-gray-800">{{ $project->end_date->format('F d, Y') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-dollar-sign text-primary-600 mr-3"></i> Funding
                        </h3>
                        <div class="space-y-3">
                            @if($project->total_funding)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Total Funding:</span>
                                    <span class="font-semibold text-gray-800 text-xl text-primary-600">${{ number_format($project->total_funding, 2) }}</span>
                                </div>
                            @else
                                <p class="text-gray-500">Funding info not specified</p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Investors/Brands -->
                @if($project->investor)
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-building text-primary-600 mr-3"></i> Investors & Brands
                        </h3>
                        <div class="flex flex-wrap gap-2">
                            @foreach(explode(',', $project->investor) as $investor)
                                <span class="bg-primary-100 text-primary-700 px-4 py-2 rounded-full font-semibold text-sm">
                                    {{ trim($investor) }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Project URL -->
                @if($project->url)
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-link text-primary-600 mr-3"></i> Project Link
                        </h3>
                        <a href="{{ $project->url }}" target="_blank" class="text-primary-600 hover:text-primary-700 hover:underline break-all">
                            {{ $project->url }}
                            <i class="fas fa-external-link-alt ml-2 text-sm"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Tasks Section -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-tasks text-primary-600 mr-2"></i> Tasks
                </h3>
                <span class="text-sm font-semibold text-gray-600">{{ $project->tasks->count() }} total</span>
            </div>

            @if($project->tasks->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-4 py-2 text-left text-gray-700 font-semibold">Title</th>
                                <th class="px-4 py-2 text-left text-gray-700 font-semibold">Status</th>
                                <th class="px-4 py-2 text-left text-gray-700 font-semibold">Priority</th>
                                <th class="px-4 py-2 text-left text-gray-700 font-semibold">Due Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($project->tasks as $task)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-4 py-3 text-gray-800">{{ $task->title }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                                            @if($task->status == 'completed') bg-green-100 text-green-700
                                            @elseif($task->status == 'in_progress') bg-blue-100 text-blue-700
                                            @elseif($task->status == 'on_hold') bg-yellow-100 text-yellow-700
                                            @else bg-gray-100 text-gray-700
                                            @endif
                                        ">
                                            {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                                            @if($task->priority == 'urgent') bg-red-100 text-red-700
                                            @elseif($task->priority == 'high') bg-orange-100 text-orange-700
                                            @elseif($task->priority == 'medium') bg-blue-100 text-blue-700
                                            @else bg-gray-100 text-gray-700
                                            @endif
                                        ">
                                            {{ ucfirst($task->priority) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        @if($task->due_date)
                                            {{ $task->due_date->format('M d, Y') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8">
                    <i class="fas fa-inbox text-gray-300 text-4xl mb-2"></i>
                    <p class="text-gray-600">No tasks yet. Create one to get started!</p>
                </div>
            @endif
        </div>
    </div>
</main>
@endsection
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('merchant.projects.index') }}" class="flex-1 px-8 py-3 bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold rounded-lg transition duration-300 text-center">
                        <i class="fas fa-list mr-2"></i> Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
