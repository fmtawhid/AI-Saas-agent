<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Merchant\AdminController as MerchantDashboard;
use App\Http\Controllers\Merchant\SettingController;
use App\Http\Controllers\Merchant\ProjectsController;
use App\Http\Controllers\Merchant\AgentController;
use App\Http\Controllers\Merchant\AiChatController;
use App\Http\Controllers\Merchant\AgentActionController;

Route::middleware(['auth','merchant'])->prefix('merchant')->name('merchant.')->group(function() {
    Route::get('/', [MerchantDashboard::class, 'index'])->name('index');
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Debug Routes (for troubleshooting - remove in production)
    Route::get('/debug/api-config', [\App\Http\Controllers\Merchant\DebugController::class, 'checkApiConfig'])->name('debug.api-config');
    Route::get('/debug/test-endpoint', [\App\Http\Controllers\Merchant\DebugController::class, 'testOpenRouterEndpoint'])->name('debug.test-endpoint');
    Route::get('/debug/test-chat', [\App\Http\Controllers\Merchant\DebugController::class, 'testChatEndpoint'])->name('debug.test-chat');

    // Projects Routes
    Route::get('/projects', [ProjectsController::class, 'index'])->name('projects.index');
    Route::get('/projects/{id}', [ProjectsController::class, 'show'])->name('projects.show');
    Route::post('/projects/{id}/join', [ProjectsController::class, 'join'])->name('projects.join');
    Route::post('/projects/{id}/leave', [ProjectsController::class, 'leave'])->name('projects.leave');
    Route::get('/my-projects', [ProjectsController::class, 'myProjects'])->name('projects.my');

    // AI Agents Routes
    Route::resource('agents', AgentController::class);
    Route::post('/agents/{agent}/knowledge', [AgentController::class, 'addKnowledge'])->name('agents.knowledge.add');
    Route::delete('/agents/{agent}/knowledge/{knowledge}', [AgentController::class, 'removeKnowledge'])->name('agents.knowledge.remove');
    Route::post('/agents/{agent}/tools', [AgentController::class, 'updateToolAccess'])->name('agents.tools.update');
    Route::post('/agents/{agent}/test', [AgentController::class, 'testAgent'])->name('agents.test');
    Route::get('/api/test-connection', [AgentController::class, 'testApiConnection'])->name('api.test-connection');

    // AI Chat Routes
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [AiChatController::class, 'index'])->name('index');
        Route::post('/agents/{agent}/message', [AiChatController::class, 'sendMessage'])->name('send');
        Route::get('/agents/{agent}/stream', [AiChatController::class, 'streamMessage'])->name('stream');
        Route::get('/agents/{agent}/history', [AiChatController::class, 'getHistory'])->name('history');
        Route::post('/agents/{agent}/session', [AiChatController::class, 'createSession'])->name('session.create');
        Route::post('/agents/{agent}/session/save', [AiChatController::class, 'saveSession'])->name('session.save');
        Route::get('/agents/{agent}/sessions', [AiChatController::class, 'getSessions'])->name('sessions.list');
        Route::delete('/agents/{agent}/session', [AiChatController::class, 'deleteSession'])->name('session.delete');
        Route::get('/agents/{agent}/stats', [AiChatController::class, 'getStats'])->name('stats');
        Route::get('/agents/{agent}/export', [AiChatController::class, 'exportHistory'])->name('export');
    });

    // AI Agent Actions (for AI to manage projects/tasks)
    Route::prefix('agent/actions')->name('agent.actions.')->group(function () {
        // Projects API for AI agents
        Route::get('/agents/{agent}/projects', [AgentActionController::class, 'getProjects'])->name('projects.list');
        Route::post('/agents/{agent}/projects', [AgentActionController::class, 'createProject'])->name('projects.create');
        Route::put('/agents/{agent}/projects/{project}', [AgentActionController::class, 'updateProject'])->name('projects.update');
        Route::delete('/agents/{agent}/projects/{project}', [AgentActionController::class, 'deleteProject'])->name('projects.delete');

        // Tasks API for AI agents
        Route::get('/agents/{agent}/projects/{project}/tasks', [AgentActionController::class, 'getProjectTasks'])->name('tasks.list');
        Route::post('/agents/{agent}/projects/{project}/tasks', [AgentActionController::class, 'createTask'])->name('tasks.create');
        Route::put('/agents/{agent}/projects/{project}/tasks/{task}', [AgentActionController::class, 'updateTask'])->name('tasks.update');
        Route::delete('/agents/{agent}/projects/{project}/tasks/{task}', [AgentActionController::class, 'deleteTask'])->name('tasks.delete');

        // Summary endpoint
        Route::get('/agents/{agent}/summary', [AgentActionController::class, 'getTasksSummary'])->name('summary');
    });
});





