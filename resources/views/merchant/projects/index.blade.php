@extends('merchant.layout.layout')

@section('content')
<main class="flex-1 overflow-y-auto p-4 md:p-6 bg-gray-50">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-3xl font-bold text-gray-800">My Projects</h2>
                <p class="text-gray-600 mt-1">Manage your projects and tasks</p>
            </div>
            <a href="{{ route('merchant.projects.create') }}" class="px-6 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-lg shadow-md transition duration-300">
                <i class="fas fa-plus mr-2"></i>Create Project
            </a>
        </div>

        <!-- Alerts -->
        @if(session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg flex justify-between items-center">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.style.display='none'" class="text-green-700 font-bold">×</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg flex justify-between items-center">
                <span>{{ session('error') }}</span>
                <button onclick="this.parentElement.style.display='none'" class="text-red-700 font-bold">×</button>
            </div>
        @endif

        <!-- Projects Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($projects as $project)
                <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition duration-300 overflow-hidden">
                    <!-- Image -->
                    <div class="relative h-48 bg-gray-200 overflow-hidden">
                        @if($project->image)
                            <img src="{{ asset('storage/' . $project->image) }}" alt="{{ $project->title }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                        @else
                            <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-primary-100 to-primary-50">
                                <i class="fas fa-image text-primary-200 text-4xl"></i>
                            </div>
                        @endif
                        
                        <!-- Status Badge -->
                        <div class="absolute top-3 right-3 bg-blue-500 text-white px-3 py-1 rounded-full text-xs font-semibold">
                            {{ ucfirst($project->status) }}
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="p-4">
                        <h3 class="text-lg font-bold text-gray-800 mb-2 truncate">{{ $project->title ?? 'Untitled Project' }}</h3>
                        
                        <p class="text-gray-600 text-sm mb-4 line-clamp-2">{{ Str::limit($project->description, 80) ?? 'No description' }}</p>

                        <!-- Project Info -->
                        <div class="space-y-2 mb-4 text-sm text-gray-600">
                            @if($project->start_date)
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-alt text-primary-600 mr-2 w-4"></i>
                                    <span>{{ $project->start_date->format('M d, Y') }}</span>
                                </div>
                            @endif

                            <div class="flex items-center">
                                <i class="fas fa-tasks text-primary-600 mr-2 w-4"></i>
                                <span>{{ $project->tasks->count() }} tasks</span>
                            </div>

                            @if($project->total_funding)
                                <div class="flex items-center">
                                    <i class="fas fa-dollar-sign text-primary-600 mr-2 w-4"></i>
                                    <span>${{ number_format($project->total_funding, 0) }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex gap-2">
                            <a href="{{ route('merchant.projects.show', $project->id) }}" class="flex-1 px-3 py-2 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-lg transition duration-300 text-center text-sm">
                                <i class="fas fa-eye mr-1"></i>View
                            </a>
                            
                            <a href="{{ route('merchant.projects.edit', $project->id) }}" class="flex-1 px-3 py-2 bg-yellow-500 hover:bg-yellow-600 text-white font-semibold rounded-lg transition duration-300 text-center text-sm">
                                <i class="fas fa-edit mr-1"></i>Edit
                            </a>
                            
                            <form action="{{ route('merchant.projects.destroy', $project->id) }}" method="POST" style="display: inline; flex: 1;" onsubmit="return confirm('Are you sure you want to delete this project?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full px-3 py-2 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-lg transition duration-300 text-sm">
                                    <i class="fas fa-trash mr-1"></i>Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12">
                    <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                    <p class="text-gray-600 text-lg mb-4">No projects yet</p>
                    <a href="{{ route('merchant.projects.create') }}" class="px-6 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-lg">
                        Create Your First Project
                    </a>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="mt-8 flex justify-center">
            {{ $projects->links() }}
        </div>
    </div>
</main>
@endsection
