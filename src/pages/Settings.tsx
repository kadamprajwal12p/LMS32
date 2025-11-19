import { Settings as SettingsIcon } from 'lucide-react';

function Settings() {
  return (
    <div className="space-y-6">
      <div className="flex items-center">
        <SettingsIcon className="h-8 w-8 text-blue-600 mr-3" />
        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Settings</h1>
      </div>

      <div className="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
        <p className="text-gray-600 dark:text-gray-400">
          Settings page - Additional configuration options will be available here.
        </p>
      </div>
    </div>
  );
}

export default Settings;