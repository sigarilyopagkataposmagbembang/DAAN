<div class="daan-dashboard-grid daan-dashboard-grid-3">
    <!-- Users Management Card -->
    <article class="dashboard-card">
        <div class="dashboard-card-header">
            <i data-lucide="users" class="h-6 w-6 text-daan-blue"></i>
            <h2 class="mt-4 font-semibold text-daan-ink">User Management</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Review and manage registered accounts</p>
        </div>
        <div class="dashboard-card-body">
            <?php
            $repo = new \Daan\Repositories\UserRepository(database_connection());
            $users = $repo->findAll();
            ?>
            <?php if (empty($users)): ?>
                <p class="text-slate-600 mt-4">No users found.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr>
                                <th class="text-left text-xs font-medium text-slate-600 px-6 py-3">Name</th>
                                <th class="text-left text-xs font-medium text-slate-600 px-6 py-3">Email</th>
                                <th class="text-left text-xs font-medium text-slate-600 px-6 py-3">Role</th>
                                <th class="text-left text-xs font-medium text-slate-600 px-6 py-3">Status</th>
                                <th class="text-left text-xs font-medium text-slate-600 px-6 py-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr class="border-b transition-colors hover:bg-slate-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-slate-900"><?= e($user['name']) ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-slate-500"><?= e($user['email']) ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-medium rounded-full <?= match ($user['role']) {
                                            'administrator' => 'bg-daan-teal-100 text-daan-teal',
                                            'course_manager' => 'bg-daan-blue-100 text-daan-blue',
                                            'driving_instructor' => 'bg-daan-orange-100 text-daan-orange',
                                            'mentor' => 'bg-daan-green-100 text-daan-green',
                                            'registered_user' => 'bg-slate-100 text-slate-700',
                                            default => 'bg-slate-100 text-slate-700'
                                        }"><?= e($user['role']) ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-medium rounded-full <?= $user['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                            <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="/admin/users/edit/<?= e($user['id']) ?>" class="text-daan-blue text-sm underline">Edit</a>
                                        <form action="/admin/users/delete/<?= e($user['id']) ?>" method="POST" onsubmit="return confirm('Are you sure you want to delete this user?');" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <button class="text-red-600 text-sm hover:underline">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="/admin/users/create" class="mt-3 inline-block text-daan-blue text-sm underline">Create New User</a>
            <?php endif; ?>
        </div>
    </article>

    <!-- Courses Management Card -->
    <article class="dashboard-card">
        <div class="dashboard-card-header">
            <i data-lucide="book-open" class="h-6 w-6 text-daan-blue"></i>
            <h2 class="mt-4 font-semibold text-daan-ink">Course Management</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Prepare and maintain driving courses</p>
        </div>
        <div class="dashboard-card-body">
            <p class="text-slate-600">Course management features are available through the Course Manager dashboard. Use the sidebar link to access course management functions.</p>
            <a href="/course-manager" class="mt-3 inline-block text-daan-blue text-sm underline">Go to Course Manager</a>
        </div>
    </article>

    <!-- Assessments Management Card -->
    <article class="dashboard-card">
        <div class="dashboard-card-header">
            <i data-lucide="clipboard-check" class="h-6 w-6 text-daan-blue"></i>
            <h2 class="mt-4 font-semibold text-daan-ink">Assessment Management</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Manage TDC assessments, questions, and answer choices</p>
        </div>
        <div class="dashboard-card-body">
            <p class="text-slate-600">Assessment management features are under development. This section will support creating and managing practice examinations for learners.</p>
        </div>
    </article>

    <!-- Content Management Card -->
    <article class="dashboard-card">
        <div class="dashboard-card-header">
            <i data-lucide="file-text" class="h-6 w-6 text-daan-blue"></i>
            <h2 class="mt-4 font-semibold text-daan-ink">Content Management</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Maintain platform information and knowledge-base content</p>
        </div>
        <div class="dashboard-card-body">
            <p class="text-slate-600">Content management features are under development. This section will support managing knowledge-base articles and platform information.</p>
        </div>
    </article>

    <!-- Analytics Card -->
    <article class="dashboard-card">
        <div class="dashboard-card-header">
            <i data-lucide="chart-no-axes-column-increasing" class="h-6 w-6 text-daan-blue"></i>
            <h2 class="mt-4 font-semibold text-daan-ink">Analytics</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Platform activity and learning reports</p>
        </div>
        <div class="dashboard-card-body">
            <p class="text-slate-600">Analytics dashboard is under development. This section will provide platform usage statistics, course enrollment trends, learner progress reports, and other analytical data.</p>
        </div>
    </article>
</div>