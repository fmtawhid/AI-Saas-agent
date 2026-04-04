@extends('merchant.layout.layout')

@section('content')
<main class="flex-1 overflow-y-auto p-4 md:p-6 bg-gray-50">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Edit Project</h2>
            <p class="text-gray-600 mt-1">Update project details</p>
        </div>

        <!-- Error Messages -->
        @if($errors->any())
            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg">
                <h3 class="font-semibold mb-2">Please fix the following errors:</h3>
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form -->
        <form action="{{ route('merchant.projects.update', $project->id) }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-lg shadow-md p-6">
            @csrf
            @method('PUT')

            <!-- Title -->
            <div class="mb-6">
                <label for="title" class="block text-gray-700 font-semibold mb-2">Project Title <span class="text-red-500">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title', $project->title) }}" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600" placeholder="Enter project title">
            </div>

            <!-- Description -->
            <div class="mb-6">
                <label for="description" class="block text-gray-700 font-semibold mb-2">Description</label>
                <textarea id="description" name="description" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600" placeholder="Enter project description">{{ old('description', $project->description) }}</textarea>
            </div>

            <!-- Image -->
            <div class="mb-6">
                <label for="image" class="block text-gray-700 font-semibold mb-2">Project Image</label>
                
                @if($project->image)
                    <div class="mb-3">
                        <p class="text-gray-600 text-sm mb-2">Current Image:</p>
                        <img src="{{ asset('storage/' . $project->image) }}" alt="{{ $project->title }}" class="h-32 object-cover rounded-lg">
                    </div>
                @endif
                
                <input type="file" id="image" name="image" accept="image/*" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600">
                <p class="text-gray-500 text-sm mt-1">Max 2MB. Supported: JPEG, PNG, JPG, GIF. Leave blank to keep current image.</p>
            </div>

            <!-- Grid for two columns -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Start Date -->
                <div>
                    <label for="start_date" class="block text-gray-700 font-semibold mb-2">Start Date</label>
                    <input type="date" id="start_date" name="start_date" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600">
                </div>

                <!-- End Date -->
                <div>
                    <label for="end_date" class="block text-gray-700 font-semibold mb-2">End Date</label>
                    <input type="date" id="end_date" name="end_date" value="{{ old('end_date', $project->end_date?->format('Y-m-d')) }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600">
                </div>

                <!-- Total Funding -->
                <div>
                    <label for="total_funding" class="block text-gray-700 font-semibold mb-2">Total Funding</label>
                    <input type="number" id="total_funding" name="total_funding" value="{{ old('total_funding', $project->total_funding) }}" step="0.01" min="0" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600" placeholder="0.00">
                </div>

                <!-- Investor -->
                <div>
                    <label for="investor" class="block text-gray-700 font-semibold mb-2">Investor</label>
                    <input type="text" id="investor" name="investor" value="{{ old('investor', $project->investor) }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600" placeholder="Investor name">
                </div>

                <!-- Project URL -->
                <div>
                    <label for="url" class="block text-gray-700 font-semibold mb-2">Project URL</label>
                    <input type="text" id="url" name="url" value="{{ old('url', $project->url) }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600" placeholder="https://example.com">
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-gray-700 font-semibold mb-2">Status</label>
                    <select id="status" name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-600">
                        <option value="active" {{ old('status', $project->status) == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="paused" {{ old('status', $project->status) == 'paused' ? 'selected' : '' }}>Paused</option>
                        <option value="completed" {{ old('status', $project->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="archived" {{ old('status', $project->status) == 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
            </div>

            <!-- Buttons -->
            <div class="flex gap-4">
                <button type="submit" class="px-6 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-lg transition duration-300">
                    Update Project
                </button>
                <a href="{{ route('merchant.projects.index') }}" class="px-6 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold rounded-lg transition duration-300">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</main>
@endsection
